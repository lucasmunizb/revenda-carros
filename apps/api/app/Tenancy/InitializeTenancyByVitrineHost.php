<?php

namespace App\Tenancy;

use App\Models\Tenant;
use App\Support\Hostname;
use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Database\Models\Domain;
use Symfony\Component\HttpFoundation\Response;

/** Vitrine: a matriz vem do host. X-Tenant-Host só vale com o segredo do SSR (IP e rede não bastam). */
class InitializeTenancyByVitrineHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('tenancy.ssr_token');
        $fromSsr = $token !== '' && hash_equals($token, (string) $request->header('X-Ssr-Token'));
        $forwarded = $fromSsr ? $request->header('X-Tenant-Host') : null;
        $host = Hostname::normalize($forwarded ?? $request->getHost());
        $id = Domain::where('domain', $host)->value('tenant_id');
        $tenant = $id === null ? null : Tenant::find($id);

        abort_if($tenant === null, 404);
        tenancy()->initialize($tenant);

        return $next($request);
    }
}
