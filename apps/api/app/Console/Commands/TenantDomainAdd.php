<?php

namespace App\Console\Commands;

use App\Actions\Tenants\AddDomain;
use Illuminate\Console\Command;
use InvalidArgumentException;

class TenantDomainAdd extends Command
{
    protected $signature = 'tenant:domain-add {tenant : slug da matriz} {domain} {--primary : marca como domínio principal}';

    protected $description = 'Aponta um domínio para a matriz';

    public function handle(AddDomain $addDomain): int
    {
        try {
            $domain = $addDomain->handle((string) $this->argument('tenant'), (string) $this->argument('domain'), (bool) $this->option('primary'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("domínio {$domain} cadastrado.");

        return self::SUCCESS;
    }
}
