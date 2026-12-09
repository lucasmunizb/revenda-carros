<?php

namespace App\Console\Commands;

use App\Actions\Tenants\CreateTenant;
use Illuminate\Console\Command;
use InvalidArgumentException;

class TenantCreate extends Command
{
    protected $signature = 'tenant:create {slug} {name} {admin_email} {--admin-name=Administrador}';

    protected $description = 'Cria uma matriz com schema e usuário MySQL próprios';

    public function handle(CreateTenant $create): int
    {
        // Senha só por pergunta escondida: em argumento ficaria no histórico do shell.
        $password = (string) $this->secret('Senha do admin (mínimo 12)');

        try {
            $tenant = $create->handle(
                (string) $this->argument('slug'),
                (string) $this->argument('name'),
                (string) $this->argument('admin_email'),
                (string) $this->option('admin-name'),
                $password,
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Matriz '{$tenant->id}' criada.");

        return self::SUCCESS;
    }
}
