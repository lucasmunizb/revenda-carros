<?php

use App\Models\Tenant;
use App\Models\Tenant\User;
use Illuminate\Support\Facades\DB;
use Stancl\Tenancy\Database\Models\Domain;
use Tests\Support\CleansTenants;

uses(CleansTenants::class);

beforeEach(function () {
    createTenant('lojaa');
    createTenant('lojab');
});

test('tenant:domain-add cadastra o domínio normalizado e marca o principal', function () {
    $password = Tenant::find('lojaa')->tenancy_db_password;

    $this->artisan('tenant:domain-add', ['tenant' => 'lojaa', 'domain' => 'WWW.LojaA.com.br.', '--primary' => true])->assertSuccessful();

    expect(Domain::where('domain', 'www.lojaa.com.br')->value('tenant_id'))->toBe('lojaa')
        ->and(Tenant::find('lojaa')->primary_domain)->toBe('www.lojaa.com.br');

    // O save() regrava a coluna data: a senha do banco da matriz tem de continuar cifrada uma única vez.
    $raw = json_decode(DB::table('tenants')->where('id', 'lojaa')->value('data'), true)['tenancy_db_password'];
    expect($raw)->not->toBe($password)
        ->and(decrypt($raw, false))->toBe($password)
        ->and(Tenant::find('lojaa')->run(fn () => User::count()))->toBe(1);
});

test('repetir o próprio domínio serve para torná-lo principal', function () {
    $this->artisan('tenant:domain-add', ['tenant' => 'lojaa', 'domain' => 'lojaa.com.br'])->assertSuccessful();
    $this->artisan('tenant:domain-add', ['tenant' => 'lojaa', 'domain' => 'lojaa.com.br', '--primary' => true])->assertSuccessful();

    expect(Domain::where('domain', 'lojaa.com.br')->count())->toBe(1)
        ->and(Tenant::find('lojaa')->primary_domain)->toBe('lojaa.com.br');
});

test('tenant:domain-add recusa', function (string $tenant, string $domain, string $reason) {
    $this->artisan('tenant:domain-add', ['tenant' => 'lojab', 'domain' => 'lojab.com.br'])->assertSuccessful();

    $this->artisan('tenant:domain-add', ['tenant' => $tenant, 'domain' => $domain])
        ->expectsOutputToContain($reason)
        ->assertFailed();
})->with([
    'domínio de outra matriz' => ['lojaa', 'lojab.com.br', 'outra matriz'],
    'subdomínio da plataforma que não é o dela' => ['lojaa', 'painel.localhost', 'plataforma'],
    'o próprio domínio base' => ['lojaa', 'localhost', 'inválido'],
    'não é um host' => ['lojaa', 'http://x.com/a', 'inválido'],
    'matriz inexistente' => ['nada', 'nada.com.br', 'não existe'],
]);

test('o host do painel não vira domínio de matriz, mesmo fora do domínio base', function () {
    config(['tenancy.painel_host' => 'Painel.Gestao.com.br']);   // o deploy aceita maiúsculas

    $this->artisan('tenant:domain-add', ['tenant' => 'lojaa', 'domain' => 'Painel.Gestao.com.br'])
        ->expectsOutputToContain('plataforma')
        ->assertFailed();
});

test('nenhuma matriz nasce com o slug que daria no host do painel', function () {
    expect(fn () => createTenant('painel'))->toThrow(InvalidArgumentException::class, 'plataforma')
        ->and(schemaExists('painel'))->toBeFalse();
});
