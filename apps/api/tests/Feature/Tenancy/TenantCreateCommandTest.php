<?php

use Tests\Support\CleansTenants;

uses(CleansTenants::class);

test('tenant:create lê a senha escondida e cria a matriz', function () {
    $this->artisan('tenant:create', ['slug' => 'lojaz', 'name' => 'Loja Z', 'admin_email' => 'z@x.com'])
        ->expectsQuestion('Senha do admin (mínimo 12)', 'senha-forte-123')
        ->assertSuccessful();

    expect(schemaExists('lojaz'))->toBeTrue();
});

test('tenant:create repassa o motivo da recusa', function () {
    $this->artisan('tenant:create', ['slug' => 'X', 'name' => 'X', 'admin_email' => 'z@x.com'])
        ->expectsQuestion('Senha do admin (mínimo 12)', 'senha-forte-123')
        ->expectsOutputToContain('slug')
        ->assertFailed();
});
