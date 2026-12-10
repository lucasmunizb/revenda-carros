<?php

use App\Models\Tenant\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Tests\Support\CleansTenants;

uses(CleansTenants::class);

beforeEach(function () {
    config(['tenancy.internal_cidrs' => ['10.0.0.0/8']]);
    createTenant('lojaa');
    createTenant('lojab');

    Route::middleware('painel')->get('/api/v1/_probe', fn () => ['tenant' => tenant()->getTenantKey(), 'email' => Auth::user()->email]);
    // Binding implícito: só passa se o tenant for inicializado antes de auth e SubstituteBindings.
    Route::middleware('painel')->get('/api/v1/_probe/{user}', fn (User $user) => ['email' => $user->email]);
    Route::middleware('vitrine')->get('/api/v1/vitrine/_probe/{user}', fn (User $user) => ['email' => $user->email]);
});

/** Sessão como o login vai gravar (Tarefa 6): tenant + id do usuário no guard web. */
function painelSession(string $tenant): array
{
    return ['tenant_id' => $tenant, Auth::guard('web')->getName() => 1];
}

function vitrine(string $host, string $ip = '203.0.113.9', array $headers = [])
{
    return test()->withServerVariables(['REMOTE_ADDR' => $ip])->get("http://{$host}/api/v1/vitrine/site", $headers);
}

test('vitrine identifica a matriz pelo host', function () {
    vitrine('lojaa.localhost')->assertOk()->assertExactJson(['tenant' => 'lojaa', 'name' => 'Loja lojaa']);
    vitrine('lojab.localhost')->assertOk()->assertJsonPath('tenant', 'lojab');
});

test('host não cadastrado é 404 problem+json', function () {
    vitrine('naoexiste.com')->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
});

test('X-Tenant-Host de fora da rede interna é ignorado', function () {
    vitrine('lojaa.localhost', headers: ['X-Tenant-Host' => 'lojab.localhost'])->assertJsonPath('tenant', 'lojaa');
    // X-Forwarded-For forjado não transforma ninguém em interno.
    vitrine('lojaa.localhost', headers: ['X-Tenant-Host' => 'lojab.localhost', 'X-Forwarded-For' => '10.0.0.5'])
        ->assertJsonPath('tenant', 'lojaa');
});

test('X-Tenant-Host da rede interna vale, com porta, maiúsculas e ponto final', function () {
    vitrine('api.interna', '10.0.0.5', ['X-Tenant-Host' => 'LojaB.localhost.:8090'])->assertOk()->assertJsonPath('tenant', 'lojab');
});

test('sem lista de redes internas o cabeçalho nunca vale', function () {
    config(['tenancy.internal_cidrs' => []]);

    vitrine('lojaa.localhost', '10.0.0.5', ['X-Tenant-Host' => 'lojab.localhost'])->assertJsonPath('tenant', 'lojaa');
});

test('vitrine resolve model binding no schema da matriz', function () {
    $this->get('http://lojab.localhost/api/v1/vitrine/_probe/1')->assertOk()->assertJsonPath('email', 'dono@lojab.test');
});

test('painel sem sessão é 401 problem+json, mesmo sem pedir JSON', function () {
    $this->get('/api/v1/_probe')->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
});

test('painel usa a matriz da sessão para autenticar e para o model binding', function () {
    foreach (['lojaa', 'lojab'] as $tenant) {
        $this->withSession(painelSession($tenant))->get('/api/v1/_probe')
            ->assertOk()->assertExactJson(['tenant' => $tenant, 'email' => "dono@{$tenant}.test"]);
        $this->withSession(painelSession($tenant))->get('/api/v1/_probe/1')
            ->assertOk()->assertJsonPath('email', "dono@{$tenant}.test");
        Auth::forgetGuards();
    }
});

test('sessão de matriz apagada é 401 e a sessão é invalidada', function () {
    $this->withSession(painelSession('sumiu'))->get('/api/v1/_probe')
        ->assertUnauthorized()
        ->assertSessionMissing('tenant_id');
});

test('matriz na sessão sem usuário logado é 401', function () {
    $this->withSession(['tenant_id' => 'lojaa'])->get('/api/v1/_probe')->assertUnauthorized();
});
