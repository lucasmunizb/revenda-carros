<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Support\Hostname;
use InvalidArgumentException;
use Stancl\Tenancy\Database\Models\Domain;

/** Aponta um domínio para a matriz e, se pedido, marca como o principal. */
final class AddDomain
{
    public function handle(string $tenantId, string $domain, bool $primary = false): string
    {
        $tenant = Tenant::find($tenantId) ?? throw new InvalidArgumentException("a matriz '{$tenantId}' não existe.");
        $domain = Hostname::normalize($domain);

        if (! str_contains($domain, '.') || filter_var($domain, FILTER_VALIDATE_IP)
            || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new InvalidArgumentException('domínio inválido: informe só o host, como loja.com.br.');
        }

        // Painel e subdomínios da plataforma (as próximas matrizes) são reservados.
        $base = config('tenancy.base_domain');
        if ($domain === Hostname::normalize(config('tenancy.painel_host')) || $domain === $base || (str_ends_with($domain, ".{$base}") && $domain !== "{$tenantId}.{$base}")) {
            throw new InvalidArgumentException('este endereço é da plataforma.');
        }

        $owner = Domain::where('domain', $domain)->value('tenant_id');
        if ($owner !== null && $owner !== $tenantId) {
            throw new InvalidArgumentException('o domínio já pertence a outra matriz.');
        }
        if ($owner === null) {
            $tenant->domains()->create(['domain' => $domain]);
        }

        if ($primary) {
            $tenant->primary_domain = $domain;
            $tenant->save();
        }

        return $domain;
    }
}
