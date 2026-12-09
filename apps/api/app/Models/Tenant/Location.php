<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/**
 * Filial (`branch`) ou a garagem (`garage`) da matriz.
 */
class Location extends Model
{
    protected $fillable = ['type', 'name', 'street', 'number', 'district', 'city', 'state', 'zip', 'phone', 'active'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
