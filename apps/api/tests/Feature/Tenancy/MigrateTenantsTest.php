<?php

use App\Actions\Tenants\MigrateTenants;
use App\Models\TenantMigrationRun;
use Tests\Support\CleansTenants;

uses(CleansTenants::class);

function lastStatuses(): array
{
    return TenantMigrationRun::query()->orderBy('id')->get()->pluck('status', 'tenant_id')->all();
}

test('segue depois de uma falha e diz qual matriz, qual migration e qual erro', function () {
    array_map(createTenant(...), ['aaa', 'ruim', 'zzz']);
    brokenMigrations();

    $this->artisan('tenants:migrar')
        ->expectsOutputToContain('quebra_de_proposito')
        ->expectsOutputToContain('2 ok · 1 falhou · 0 pendentes')
        ->assertFailed();

    expect(lastStatuses())->toBe(['aaa' => 'ok', 'ruim' => 'falhou', 'zzz' => 'ok']);

    $run = TenantMigrationRun::where('tenant_id', 'ruim')->sole();
    expect($run->migration)->toBe('2027_01_01_000000_quebra_de_proposito')
        ->and($run->error)->toContain('tabela_que_nao_existe');
});

test('todas passando, sai com sucesso', function () {
    createTenant('aaa');

    $this->artisan('tenants:migrar')->expectsOutputToContain('1 ok · 0 falhou · 0 pendentes')->assertSuccessful();
});

test('canário que falha impede de tocar nas outras', function () {
    array_map(createTenant(...), ['aaa', 'ruim']);
    brokenMigrations();

    $this->artisan('tenants:migrar', ['--canario' => 'ruim'])->assertFailed();

    expect(lastStatuses())->toBe(['ruim' => 'falhou', 'aaa' => 'pendente']);
});

test('para depois de falhas seguidas', function () {
    array_map(createTenant(...), ['ruim1', 'ruim2', 'zzz']);
    brokenMigrations();

    $this->artisan('tenants:migrar', ['--max-falhas' => 2])->assertFailed();

    expect(lastStatuses())->toBe(['ruim1' => 'falhou', 'ruim2' => 'falhou', 'zzz' => 'pendente']);
});

test('--so-falhas repete só quem não passou', function () {
    array_map(createTenant(...), ['aaa', 'ruim']);
    brokenMigrations();
    $this->artisan('tenants:migrar')->assertFailed();

    config(['tenancy.migration_parameters.--path' => [database_path('migrations/tenant')]]);
    $this->artisan('tenants:migrar', ['--so-falhas' => true])->expectsOutputToContain('1 ok · 0 falhou')->assertSuccessful();

    expect(TenantMigrationRun::where('tenant_id', 'aaa')->count())->toBe(1);
});

test('dado pessoal de erro de chave duplicada não é gravado', function () {
    expect(MigrateTenants::safeError("1062 Duplicate entry 'maria@x.com' for key 'users.email'"))
        ->toBe("1062 Duplicate entry '***' for key 'users.email'");
});
