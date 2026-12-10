<?php

namespace App\Actions\Tenants;

use App\Models\Tenant;
use App\Models\Tenant\Location;
use App\Models\Tenant\PrivacyPolicy;
use App\Models\Tenant\User;
use App\Models\UserIndex;
use App\Support\Hostname;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Cria uma matriz: schema, usuário MySQL, migrations, domínio, dono, garagem e política v1.
 * Exemplo de referência de Action (ADR 0004).
 */
final class CreateTenant
{
    public function __construct(private readonly MigrateTenantSchema $migrate) {}

    public function handle(string $slug, string $name, string $adminEmail, string $adminName, string $adminPassword): Tenant
    {
        $adminEmail = mb_strtolower(trim($adminEmail));
        $this->validate($slug, $adminEmail, $adminPassword);

        $tenant = new Tenant(['id' => $slug, 'name' => $name]);

        try {
            // O save dispara o pipeline do TenancyServiceProvider (schema e usuário).
            $tenant->save();
            $this->migrate->handle($tenant);
            $tenant->domains()->create(['domain' => $slug.'.'.config('tenancy.base_domain')]);
            UserIndex::create(['email' => $adminEmail, 'tenant_id' => $slug]);

            $tenant->run(function () use ($name, $adminEmail, $adminName, $adminPassword) {
                User::create(['name' => $adminName, 'email' => $adminEmail, 'password' => $adminPassword, 'role' => 'owner']);
                Location::create(['type' => 'garage', 'name' => 'Garagem', 'active' => false]);
                PrivacyPolicy::create([
                    'version' => 1,
                    'body' => strtr((string) file_get_contents(resource_path('legal/privacidade.md')), ['{{nome}}' => $name, '{{data}}' => now()->format('d/m/Y')]),
                    'published_at' => now(),
                ]);
            });
        } catch (Throwable $e) {
            try {
                $this->rollback($tenant);
            } catch (Throwable $failure) {
                // O erro original é o que importa; o do desfazer vai para o log, para limpeza manual.
                report(new RuntimeException("matriz '{$slug}' ficou pela metade", previous: $failure));
            }

            throw $e;
        }

        return $tenant;
    }

    private function validate(string $slug, string $email, string $password): void
    {
        if (! preg_match('/^[a-z0-9]{3,30}$/D', $slug)) {
            throw new InvalidArgumentException('slug inválido: use de 3 a 30 letras minúsculas ou números.');
        }
        if ($slug.'.'.config('tenancy.base_domain') === Hostname::normalize(config('tenancy.painel_host'))) {
            throw new InvalidArgumentException("'{$slug}' é um endereço da plataforma.");
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('e-mail do admin inválido.');
        }
        if (mb_strlen($password) < 12) {
            throw new InvalidArgumentException('a senha precisa de pelo menos 12 caracteres.');
        }
        if (strlen($password) > 72) {
            throw new InvalidArgumentException('a senha passa de 72 bytes e seria cortada pelo bcrypt.');
        }
        if (UserIndex::whereKey($email)->exists()) {
            throw new InvalidArgumentException('este e-mail já pertence a outra matriz.');
        }

        // Antes de criar qualquer coisa: o rollback apaga o schema, então ele não pode ser de outro.
        $database = (new Tenant(['tenancy_db_name' => config('tenancy.database.prefix').$slug]))->database();
        if (Tenant::whereKey($slug)->exists() || $database->manager()->databaseExists((string) $database->getName())) {
            throw new InvalidArgumentException("a matriz ou o schema de '{$slug}' já existe.");
        }
    }

    private function rollback(Tenant $tenant): void
    {
        tenancy()->end();

        // Sem linha gravada não há o que desfazer (e apagar por id atingiria a matriz de outra criação).
        if (! $tenant->exists) {
            return;
        }

        if ($tenant->database()->manager()->databaseExists((string) $tenant->database()->getName())) {
            $tenant->delete();   // apaga schema e usuário; domínio e user_index saem em cascata
        } else {
            $tenant->deleteQuietly();
        }
    }
}
