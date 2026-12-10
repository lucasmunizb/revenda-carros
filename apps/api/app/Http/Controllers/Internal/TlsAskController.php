<?php

namespace App\Http\Controllers\Internal;

use App\Support\Hostname;
use App\Support\InternalNetwork;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stancl\Tenancy\Database\Models\Domain;

/** O Caddy pergunta aqui antes de emitir certificado sob demanda. */
class TlsAskController
{
    public function __invoke(Request $request): Response
    {
        // Antes da consulta: de fora não dá para enumerar domínios.
        abort_unless(InternalNetwork::contains($request), 403);

        $domain = $request->query('domain');
        abort_unless(is_string($domain) && Domain::where('domain', Hostname::normalize($domain))->exists(), 404);

        return response('');
    }
}
