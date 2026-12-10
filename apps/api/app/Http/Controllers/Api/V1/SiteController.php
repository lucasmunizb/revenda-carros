<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;

/** Dados públicos da matriz dona do host. */
class SiteController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['tenant' => tenant()->getTenantKey(), 'name' => tenant('name')]);
    }
}
