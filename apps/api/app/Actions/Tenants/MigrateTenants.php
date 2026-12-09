<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Models\TenantMigrationRun;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Migra matriz por matriz, sem parar na primeira falha, e grava o resultado de cada uma.
 */
final class MigrateTenants
{
    public function __construct(private readonly MigrateTenantSchema $migrateSchema) {}

    /**
     * @param  Closure(TenantMigrationRun): void|null  $report
     * @return Collection<int, TenantMigrationRun>
     */
    public function handle(?string $canary = null, int $maxFailures = 3, bool $onlyFailed = false, ?Closure $report = null): Collection
    {
        if ($maxFailures < 1) {
            throw new InvalidArgumentException('--max-falhas precisa ser 1 ou mais.');
        }

        // Dois deploys sobrepostos migrariam a mesma matriz ao mesmo tempo. O lock cai junto com a conexão.
        $database = DB::connection('migrator');
        $lock = 'tenants:migrar:'.$database->getDatabaseName();
        if ((int) $database->scalar('SELECT GET_LOCK(?, 0)', [$lock]) !== 1) {
            throw new InvalidArgumentException('o tenants:migrar já está rodando.');
        }

        try {
            return $this->migrateAll($canary, $maxFailures, $onlyFailed, $report);
        } finally {
            $database->scalar('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    /**
     * @param  Closure(TenantMigrationRun): void|null  $report
     * @return Collection<int, TenantMigrationRun>
     */
    private function migrateAll(?string $canary, int $maxFailures, bool $onlyFailed, ?Closure $report): Collection
    {
        $ids = Tenant::query()->orderBy('id')->pluck('id');

        if ($canary !== null && ! $ids->contains($canary)) {
            throw new InvalidArgumentException("matriz canário '{$canary}' não existe.");
        }
        if ($onlyFailed) {
            // shortcut: lê o histórico inteiro, que também nunca é apagado; limitar e expurgar quando passar de milhares de linhas.
            $last = TenantMigrationRun::query()->orderBy('id')->get()->pluck('status', 'tenant_id');
            $ids = $ids->filter(fn (string $id) => $last->get($id, 'ok') !== 'ok');
        }
        if ($canary !== null) {
            $ids = $ids->sortBy(fn (string $id) => $id === $canary ? 0 : 1);
        }

        $runId = (string) Str::uuid();
        $runs = collect();
        $failuresInARow = 0;
        $stop = false;

        foreach ($ids as $id) {
            $result = $stop ? ['status' => 'pendente'] : $this->migrate($id);
            $run = TenantMigrationRun::create(['run_id' => $runId, 'tenant_id' => $id, 'release' => config('app.release')] + $result);
            $runs->push($run);

            if ($report) {
                $report($run);
            }

            $failuresInARow = $run->status === 'falhou' ? $failuresInARow + 1 : 0;
            $stop = $stop || $failuresInARow >= $maxFailures || ($id === $canary && $run->status === 'falhou');
        }

        return $runs;
    }

    /**
     * Mensagem do MySQL sem o valor que ela repete, que costuma ser dado pessoal. Nomes de tabela e coluna ficam.
     */
    public static function safeError(string $message): string
    {
        return Str::limit((string) preg_replace("/(Duplicate entry |value: )'.*?'(?= for |$)/s", "$1'***'", $message), 1000);
    }

    /**
     * @return array{status: string, duration_ms: int, migration?: string|null, error?: string}
     */
    private function migrate(string $id): array
    {
        $start = hrtime(true);
        $elapsed = fn (): int => (int) ((hrtime(true) - $start) / 1_000_000);

        try {
            $this->migrateSchema->handle(Tenant::findOrFail($id));

            return ['status' => 'ok', 'duration_ms' => $elapsed()];
        } catch (Throwable $e) {
            return [
                'status' => 'falhou',
                'duration_ms' => $elapsed(),
                'migration' => $this->firstPending($id),
                // a causa (PDO) não traz o SQL com os valores, a QueryException traz
                'error' => self::safeError(($e->getPrevious() ?? $e)->getMessage()),
            ];
        }
    }

    // Null se nem conectar no schema der.
    private function firstPending(string $id): ?string
    {
        try {
            return $this->migrateSchema->firstPending(Tenant::findOrFail($id));
        } catch (Throwable) {
            return null;
        }
    }
}
