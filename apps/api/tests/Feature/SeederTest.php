<?php

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CleansTenants;

uses(CleansTenants::class);

// Tabelas que o framework preenche em execução: semear criaria job ou sessão de mentira.
const SEM_SEED = ['migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'tenant_migration_runs'];

function tabelasVazias(): array
{
    return collect(Schema::getTables(DB::getDatabaseName()))
        ->pluck('name')
        ->diff(SEM_SEED)
        ->filter(fn (string $tabela) => DB::table($tabela)->doesntExist())
        ->values()
        ->all();
}

test('o seed preenche todas as tabelas, no central e no schema da matriz demo', function () {
    $this->seed();

    expect(tabelasVazias())->toBe([]);

    Tenant::findOrFail('demo')->run(fn () => expect(tabelasVazias())->toBe([]));
});

test('o seed cria um login conhecido e usuários suficientes para listar', function () {
    $this->seed();

    $admin = User::where('email', 'admin@teste.local')->firstOrFail();

    expect(Hash::check('password', $admin->password))->toBeTrue()
        ->and(User::count())->toBeGreaterThanOrEqual(20);
});

test('o seed só roda em local e testing', function (string $env) {
    app()->detectEnvironment(fn () => $env);

    try {
        expect(fn () => app()->call([app(DatabaseSeeder::class), 'run']))->toThrow(RuntimeException::class);
        expect(User::count())->toBe(0);
    } finally {
        // senão a limpeza dos testes pede confirmação de produção
        app()->detectEnvironment(fn () => 'testing');
    }
})->with(['production', 'staging']);

test('todo usuário da matriz demo consegue entrar no painel', function (string $email) {
    $this->seed();

    $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password-demo'])->assertNoContent();
})->with(['dono@demo.local', 'manager@demo.local', 'seller@demo.local']);
