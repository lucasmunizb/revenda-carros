<?php

namespace App\Tenancy;

use Stancl\Tenancy\DatabaseConfig;
use Stancl\Tenancy\TenantDatabaseManagers\PermissionControlledMySQLDatabaseManager;

class MySqlTenantManager extends PermissionControlledMySQLDatabaseManager
{
    // A matriz só acessa dados: sem DELETE (expurgo é de outro usuário) e sem mexer em estrutura.
    /** @var list<string> */
    public static $grants = ['SELECT', 'INSERT', 'UPDATE'];

    // No GRANT, `_` e `%` são curingas: sem escape o MySQL recusa a concessão (e ela valeria para outros nomes).
    public function createUser(DatabaseConfig $databaseConfig): bool
    {
        $user = $databaseConfig->getUsername();
        $schema = addcslashes((string) $databaseConfig->getName(), '_%');

        $this->database()->statement("CREATE USER `{$user}`@`%` IDENTIFIED BY '{$databaseConfig->getPassword()}'");

        return $this->database()->statement('GRANT '.implode(', ', static::$grants)." ON `{$schema}`.* TO `{$user}`@`%`");
    }
}
