<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Tests\Support\CleansTenants;

uses(CleansTenants::class);

// Sessão real no Redis (como em dev e prod): com `array` não há cookie nem releitura da sessão.
beforeEach(function () {
    config(['session.driver' => 'redis']);
    createTenant('lojaa');
    createTenant('lojab');
});

/** Esquece o que ficou em memória: cada chamada vira um request php-fpm novo, só com o cookie. */
function pedido(string $method, string $uri, array $data = [], ?string $session = null)
{
    tenancy()->end();
    Auth::forgetGuards();
    app('session')->forgetDrivers();

    $test = test()->withCredentials();
    if ($session !== null) {
        $test->withCookie(config('session.cookie'), $session);
    }

    return $test->json($method, $uri, $data);
}

function entrar(string $email, string $password = 'senha-forte-123', ?string $session = null)  // gitleaks:allow (senha de teste)
{
    return pedido('POST', '/api/v1/auth/login', ['email' => $email, 'password' => $password], $session);
}

function sessaoDe($response): string
{
    return $response->getCookie(config('session.cookie'))->getValue();
}

test('csrf-cookie passa pelo grupo web e entrega XSRF-TOKEN e sessão', function () {
    pedido('GET', '/sanctum/csrf-cookie')->assertNoContent()->assertCookie('XSRF-TOKEN')->assertCookie(config('session.cookie'));

    expect(app('router')->getRoutes()->getByName('sanctum.csrf-cookie')->gatherMiddleware())->toContain('web');
});

// O Laravel pula o CSRF em teste: o que dá para travar é a rota continuar no grupo que o aplica.
test('login e logout exigem CSRF (grupo web)', function (string $uri) {
    $route = app('router')->getRoutes()->match(request()->create($uri, 'POST'));

    expect(app('router')->resolveMiddleware($route->gatherMiddleware()))
        ->toContain(PreventRequestForgery::class);
})->with(['/api/v1/auth/login', '/api/v1/auth/logout']);

test('login certo é 204, com cookie de sessão HttpOnly, Secure e SameSite=lax', function () {
    $response = entrar('dono@lojaa.test')->assertNoContent()->assertSessionHas('tenant_id', 'lojaa');

    $cookie = $response->getCookie(config('session.cookie'));
    expect($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax');
});

test('o login troca o id da sessão', function () {
    $antes = sessaoDe(pedido('GET', '/sanctum/csrf-cookie'));

    $depois = sessaoDe(entrar('dono@lojaa.test', session: $antes)->assertNoContent());

    expect($depois)->not->toBe($antes);
    pedido('GET', '/api/v1/me', session: $antes)->assertUnauthorized();
});

test('a requisição seguinte usa a matriz do login e nunca a outra', function (string $loja) {
    $session = sessaoDe(entrar("dono@{$loja}.test"));

    pedido('GET', '/api/v1/me', session: $session)->assertOk()->assertExactJson([
        'id' => 1,
        'name' => 'Dono',
        'email' => "dono@{$loja}.test",
        'role' => 'owner',
        'tenant' => ['id' => $loja, 'name' => "Loja {$loja}"],
    ]);
})->with(['lojaa', 'lojab']);

test('e-mail com maiúsculas e espaços entra', function () {
    entrar('  Dono@LojaA.test ')->assertNoContent();
});

test('senha errada e e-mail inexistente dão a mesma resposta 422', function () {
    $errada = entrar('dono@lojaa.test', 'senha-errada-123')->assertUnprocessable()->assertJsonValidationErrorFor('email');
    $inexistente = entrar('ninguem@lojaa.test', 'senha-errada-123')->assertUnprocessable();

    expect($inexistente->json())->toBe($errada->json());
});

test('entrada malformada é 422', function (array $dados) {
    pedido('POST', '/api/v1/auth/login', $dados)->assertUnprocessable();
})->with([
    'vazio' => [[]],
    'e-mail em lista' => [['email' => ['a@b.co'], 'password' => 'x']],
    'senha em lista' => [['email' => 'dono@lojaa.test', 'password' => ['x']]],
]);

test('a 6ª tentativa no mesmo minuto é 429, mesmo com a senha certa', function (string $email) {
    foreach (range(1, 5) as $_) {
        entrar($email, 'senha-errada-123')->assertUnprocessable();
    }

    entrar(mb_strtoupper($email))->assertTooManyRequests()->assertHeader('Retry-After');
    entrar('dono@lojab.test')->assertNoContent();   // o limite é por IP + e-mail
})->with(['dono@lojaa.test', 'ninguem@lojaa.test']);

test('depois do logout a sessão antiga não vale', function () {
    $session = sessaoDe(entrar('dono@lojaa.test'));

    pedido('POST', '/api/v1/auth/logout', session: $session)->assertNoContent();

    pedido('GET', '/api/v1/me', session: $session)->assertUnauthorized();
});

test('me e logout sem sessão são 401', function () {
    pedido('GET', '/api/v1/me')->assertUnauthorized();
    pedido('POST', '/api/v1/auth/logout')->assertUnauthorized();
});

function doIp(string $ip): void
{
    test()->withServerVariables(['REMOTE_ADDR' => $ip]);
}

test('um IP não testa muitos e-mails: a 21ª tentativa no minuto é 429', function () {
    doIp('203.0.113.9');
    foreach (range(1, 20) as $i) {
        entrar("alvo{$i}@lojaa.test", 'senha-errada-123')->assertUnprocessable();
    }

    entrar('dono@lojaa.test')->assertTooManyRequests()->assertHeader('Retry-After');

    doIp('198.51.100.7');
    entrar('dono@lojaa.test')->assertNoContent();
});

test('insistir num e-mail já bloqueado não gasta o limite do IP da equipe', function () {
    foreach (range(1, 25) as $_) {
        entrar('dono@lojaa.test', 'senha-errada-123');
    }

    entrar('dono@lojab.test')->assertNoContent();
});
