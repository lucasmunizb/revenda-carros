<?php

use Tests\Support\CleansTenants;

uses(CleansTenants::class);

test('o usuário MySQL de uma matriz não lê o schema de outra', function () {
    $a = createTenant('lojaa');
    createTenant('lojab');

    $db = $a->database()->connection();
    $pdo = new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['database']}", $db['username'], $db['password']);

    expect($pdo->query('SELECT count(*) FROM users')->fetchColumn())->toBe(1)
        ->and(fn () => $pdo->query('SELECT * FROM testing_tenant_lojab.users'))->toThrow(PDOException::class, '1142');
});
