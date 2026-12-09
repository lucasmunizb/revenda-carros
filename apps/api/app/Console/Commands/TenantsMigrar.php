<?php

namespace App\Console\Commands;

use App\Actions\Tenants\MigrateTenants;
use App\Models\TenantMigrationRun;
use Illuminate\Console\Command;
use InvalidArgumentException;

class TenantsMigrar extends Command
{
    protected $signature = 'tenants:migrar
        {--canario= : matriz migrada primeiro; se falhar, as outras não são tocadas}
        {--max-falhas=3 : para depois de tantas falhas seguidas}
        {--so-falhas : só quem não passou na última execução}';

    protected $description = 'Migra todas as matrizes e relata quais passaram, quais falharam e onde';

    public function handle(MigrateTenants $migrate): int
    {
        try {
            $runs = $migrate->handle(
                $this->option('canario') ?: config('tenancy.canary'),
                (int) $this->option('max-falhas'),
                (bool) $this->option('so-falhas'),
                $this->report(...),
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $count = fn (string $status): int => $runs->where('status', $status)->count();
        $this->newLine();
        $this->line("{$count('ok')} ok · {$count('falhou')} falhou · {$count('pendente')} pendentes");

        return $count('ok') === $runs->count() ? self::SUCCESS : self::FAILURE;
    }

    private function report(TenantMigrationRun $run): void
    {
        $this->line(str_pad($run->tenant_id.' ', 32, '.').' '.($run->status === 'falhou' ? 'FALHOU' : $run->status));

        if ($run->status === 'falhou') {
            $this->line('   migration: '.($run->migration ?? 'não identificada'));
            $this->line('   erro: '.$run->error);
        }
    }
}
