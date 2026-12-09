<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // Dados de teste (CI e ambiente `make teste`). Tabela nova = factory + linhas aqui (SeederTest cobra).
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seed de teste não roda em produção.');
        }

        User::factory()->create(['name' => 'Admin Teste', 'email' => 'admin@teste.local']);
        User::factory(20)->create();
        User::factory(3)->unverified()->create();
    }
}
