<?php

namespace App\Tenancy;

use App\Models\Tenant;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Painel: a matriz vem da sessão. Sem matriz não passa (nunca autentica no banco central). */
class InitializeTenancyFromSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->session()->get('tenant_id');
        $tenant = is_string($id) ? Tenant::find($id) : null;

        if ($tenant === null) {
            if ($id !== null) {
                $request->session()->invalidate();
            }

            throw new AuthenticationException;
        }

        tenancy()->initialize($tenant);

        return $next($request);
    }
}
