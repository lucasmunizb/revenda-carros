<?php

namespace Tests\Support;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;

/**
 * Testes que criam matriz de verdade. DatabaseMigrations e não RefreshDatabase:
 * criar schema faz commit implícito no MySQL e quebraria a transação do teste.
 */
trait CleansTenants
{
    use DatabaseMigrations;

    protected function setUpCleansTenants(): void
    {
        $this->removeTestTenants();
        $this->beforeApplicationDestroyed(fn () => $this->removeTestTenants());
    }

    // Pelo pacote, não por SQL à mão. Só o prefixo da suíte; sobras de execução interrompida também saem.
    private function removeTestTenants(): void
    {
        tenancy()->end();

        $schemas = DB::connection('migrator')->select("SELECT SCHEMA_NAME AS name FROM information_schema.SCHEMATA WHERE SCHEMA_NAME LIKE 'testing\\_tenant\\_%'");
        $users = DB::connection('migrator')->select("SELECT User AS name FROM mysql.user WHERE User LIKE 'x\\_%'");

        foreach ($schemas as $schema) {
            $tenant = new Tenant(['tenancy_db_name' => $schema->name, 'tenancy_db_username' => 'x_sem_usuario']);
            $tenant->database()->manager()->deleteDatabase($tenant);
        }
        foreach ($users as $user) {
            $config = (new Tenant(['tenancy_db_username' => $user->name]))->database();
            $config->manager()->deleteUser($config);
        }
    }
}
