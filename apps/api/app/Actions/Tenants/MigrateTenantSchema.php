<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Aplica as migrations no schema de uma matriz com o usuário de manutenção:
 * o da matriz não tem permissão de mexer em estrutura.
 */
final class MigrateTenantSchema
{
    private const CONNECTION = 'tenant_migrator';

    public function handle(Tenant $tenant): void
    {
        $this->onSchema($tenant, function () {
            Artisan::call('migrate', [
                '--database' => self::CONNECTION,
                '--path' => config('tenancy.migration_parameters.--path'),
                '--realpath' => true,
                '--force' => true,
            ]);
        });
    }

    // A que quebrou é a primeira ainda não registrada.
    public function firstPending(Tenant $tenant): ?string
    {
        return $this->onSchema($tenant, function () {
            /** @var Migrator $migrator */
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles(config('tenancy.migration_parameters.--path'));
            $ran = $migrator->usingConnection(self::CONNECTION, fn () => $migrator->getRepository()->getRan());

            return array_values(array_diff(array_keys($files), $ran))[0] ?? null;
        });
    }

    private function onSchema(Tenant $tenant, callable $callback): mixed
    {
        $central = (string) config('tenancy.database.central_connection');
        config(['database.connections.'.self::CONNECTION => array_merge(
            (array) config('database.connections.migrator'),
            ['database' => $tenant->database()->getName()],
        )]);
        DB::purge(self::CONNECTION);

        try {
            tenancy()->initialize($tenant);

            return $callback();
        } finally {
            tenancy()->end();
            // O Migrator do Laravel não volta a conexão quando a migration lança.
            app('migrator')->setConnection($central);
            DB::setDefaultConnection($central);
            DB::purge(self::CONNECTION);
        }
    }
}
