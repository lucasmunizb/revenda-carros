<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Support\Hostname;
use App\Support\InternalNetwork;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;
use Symfony\Component\HttpFoundation\Response;

/** Vitrine: a matriz vem do host. X-Tenant-Host (SSR) só vale vindo da rede interna. */
class InitializeTenancyByVitrineHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $forwarded = InternalNetwork::contains($request) ? $request->header('X-Tenant-Host') : null;
        $host = Hostname::normalize($forwarded ?? $request->getHost());
        $id = Domain::where('domain', $host)->value('tenant_id');
        $tenant = $id === null ? null : Tenant::find($id);

        abort_if($tenant === null, 404);
        tenancy()->initialize($tenant);

        return $next($request);
    }
}
