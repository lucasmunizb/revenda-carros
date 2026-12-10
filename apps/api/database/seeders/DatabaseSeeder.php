<?php

namespace Database\Seeders;

use App\Actions\Tenants\CreateTenant;
use App\Models\Tenant\Location;
use App\Models\Tenant\User as TenantUser;
use App\Models\User;
use App\Models\UserIndex;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    // Único seeder (testes, CI e `make teste`). Tabela nova ganha linhas aqui (SeederTest cobra).
    // Sem WithoutModelEvents: é o evento do model que cria o schema da matriz.
    public function run(CreateTenant $createTenant): void
    {
        // Senhas conhecidas: nunca em staging ou produção.
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Seed de teste só roda em local e testing.');
        }

        User::factory()->create(['name' => 'Admin Teste', 'email' => 'admin@teste.local']);
        User::factory(20)->create();
        User::factory(3)->unverified()->create();

        $createTenant->handle('demo', 'Revenda Demo', 'dono@demo.local', 'Dono Demo', 'password-demo')->run(function () {
            foreach (['manager' => 'Gerente', 'seller' => 'Vendedor'] as $role => $name) {
                TenantUser::create(['name' => "{$name} Demo", 'email' => "{$role}@demo.local", 'password' => 'password-demo', 'role' => $role]);
                UserIndex::create(['email' => "{$role}@demo.local", 'tenant_id' => 'demo']);   // sem o índice não há login
            }
            foreach (['Centro' => 'Campinas', 'Zona Sul' => 'São Paulo'] as $branch => $city) {
                Location::create(['type' => 'branch', 'name' => "Filial {$branch}", 'city' => $city, 'state' => 'SP']);
            }
        });
    }
}
