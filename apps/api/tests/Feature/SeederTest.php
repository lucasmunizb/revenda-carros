<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

// Tabelas que o framework preenche em execução: semear criaria job ou sessão de mentira.
const SEM_SEED = ['migrations', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

// shortcut: cobre só o banco central; estender ao schema do tenant quando existir (Tarefa 4).
test('o seed preenche todas as tabelas', function () {
    $this->seed();

    $vazias = collect(Schema::getTables(DB::getDatabaseName()))
        ->pluck('name')
        ->diff(SEM_SEED)
        ->filter(fn (string $tabela) => DB::table($tabela)->doesntExist());

    expect($vazias->values()->all())->toBe([]);
});

test('o seed cria um login conhecido e usuários suficientes para listar', function () {
    $this->seed();

    $admin = User::where('email', 'admin@teste.local')->firstOrFail();

    expect(Hash::check('password', $admin->password))->toBeTrue()
        ->and(User::count())->toBeGreaterThanOrEqual(20);
});

test('o seed se recusa a rodar em produção', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(DatabaseSeeder::class)->run())->toThrow(RuntimeException::class);
    expect(User::count())->toBe(0);
});
