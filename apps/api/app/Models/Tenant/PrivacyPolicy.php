<?php

namespace App\Models\Tenant;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $version
 * @property string $body
 */
class PrivacyPolicy extends Model
{
    protected $primaryKey = 'version';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['version', 'body', 'published_at'];

    public static function current(): self
    {
        return self::query()->orderByDesc('version')->firstOrFail();
    }
}
