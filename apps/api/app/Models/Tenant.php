<?php

namespace App\Models;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * Matriz. `id` é o slug.
 *
 * @property string $id
 * @property string $name
 * @property string|null $primary_domain
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase, HasDomains;

    protected $casts = ['tenancy_db_password' => 'encrypted'];

    // O pacote consulta chaves internas que não existem; com models estritos isso lançaria.
    public function getInternal(string $key): mixed
    {
        $attribute = static::internalPrefix().$key;

        return array_key_exists($attribute, $this->attributes) ? $this->getAttribute($attribute) : null;
    }
}
