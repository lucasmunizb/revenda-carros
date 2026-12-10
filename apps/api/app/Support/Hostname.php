<?php

namespace App\Support;

final class Hostname
{
    /** Mesma forma em que o domínio é gravado: minúsculo, sem porta e sem ponto final. */
    public static function normalize(string $host): string
    {
        return rtrim((string) preg_replace('/:\d+$/', '', mb_strtolower(trim($host))), '.');
    }
}
