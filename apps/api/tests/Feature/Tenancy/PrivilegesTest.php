<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Tests\Support\CleansTenants;

uses(CleansTenants::class);

function pdoFor(Tenant $tenant): PDO
{
    $db = $tenant->database()->connection();

    return new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['database']}", $db['username'], $db['password']);
}

test('o usuário da matriz só lê, insere e atualiza o próprio schema', function () {
    $pdo = pdoFor(createTenant('lojaa'));

    $grants = $pdo->query('SHOW GRANTS')->fetchAll(PDO::FETCH_COLUMN);

    expect($grants)->toHaveCount(2)
        ->and($grants[0])->toStartWith('GRANT USAGE ON *.*')
        ->and($grants[1])->toStartWith('GRANT SELECT, INSERT, UPDATE ON `testing\_tenant\_lojaa`.*')
        ->and($grants[1])->not->toContain('WITH GRANT OPTION')
        ->and(fn () => $pdo->exec('DELETE FROM users'))->toThrow(PDOException::class, '1142')
        ->and(fn () => $pdo->exec('CREATE TABLE x (id INT)'))->toThrow(PDOException::class, '1142');
});

test('o usuário da aplicação não cria schema nem usuário MySQL', function () {
    expect(fn () => DB::statement('CREATE DATABASE testing_tenant_intruso'))->toThrow(Exception::class, 'denied')
        ->and(fn () => DB::statement("CREATE USER 'x_intruso'@'%' IDENTIFIED BY 'abcDEF123456'"))->toThrow(Exception::class, 'denied');
});
