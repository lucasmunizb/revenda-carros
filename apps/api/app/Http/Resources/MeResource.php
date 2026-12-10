<?php

namespace App\Http\Resources;

use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Quem está logado e de qual matriz.
 *
 * @property User $resource
 */
class MeResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->getKey(),
            'name' => $this->resource->name,
            'email' => $this->resource->email,
            'role' => $this->resource->role,
            'tenant' => ['id' => tenant()->getTenantKey(), 'name' => tenant('name')],
        ];
    }
}
