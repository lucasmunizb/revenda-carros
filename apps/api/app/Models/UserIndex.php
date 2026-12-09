<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * E-mail de login → matriz. É por aqui que o painel descobre o tenant.
 *
 * @property string $email
 * @property string $tenant_id
 */
class UserIndex extends Model
{
    use CentralConnection;

    protected $table = 'user_index';

    protected $primaryKey = 'email';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['email', 'tenant_id'];
}
