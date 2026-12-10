<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

final class InternalNetwork
{
    /** REMOTE_ADDR, nunca ip(): com proxy confiável, X-Forwarded-For passaria a abrir o acesso interno. */
    public static function contains(Request $request): bool
    {
        return IpUtils::checkIp($request->server->getString('REMOTE_ADDR'), config('tenancy.internal_cidrs'));
    }
}
