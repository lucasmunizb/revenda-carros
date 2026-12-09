<?php

namespace App\Tenancy;

use Stancl\Tenancy\DatabaseConfig;
use Stancl\Tenancy\TenantDatabaseManagers\PermissionControlledMySQLDatabaseManager;

class MySqlTenantManager extends PermissionControlledMySQLDatabaseManager
{
    // No GRANT, `_` e `%` são curingas: sem escape o MySQL recusa a concessão (e ela valeria para outros nomes).
    public function createUser(DatabaseConfig $databaseConfig): bool
    {
        $user = $databaseConfig->getUsername();
        $schema = addcslashes((string) $databaseConfig->getName(), '_%');

        $this->database()->statement("CREATE USER `{$user}`@`%` IDENTIFIED BY '{$databaseConfig->getPassword()}'");

        return $this->database()->statement('GRANT '.implode(', ', static::$grants)." ON `{$schema}`.* TO `{$user}`@`%`");
    }
}
