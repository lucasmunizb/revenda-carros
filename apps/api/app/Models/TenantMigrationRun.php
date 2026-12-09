<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Resultado das migrations de uma matriz numa execução do `tenants:migrar`.
 *
 * @property string $run_id
 * @property string $tenant_id
 * @property string $status ok | falhou | pendente
 * @property string|null $migration
 * @property string|null $error
 */
class TenantMigrationRun extends Model
{
    use CentralConnection;

    public const UPDATED_AT = null;

    protected $fillable = ['run_id', 'tenant_id', 'status', 'migration', 'error', 'release', 'duration_ms'];
}
