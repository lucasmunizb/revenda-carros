<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Isca dos testes: quebra só nas matrizes cujo slug começa com "ruim".
return new class extends Migration
{
    public function up(): void
    {
        if (str_starts_with((string) tenant('id'), 'ruim')) {
            DB::statement('ALTER TABLE tabela_que_nao_existe ADD COLUMN x INT');
        }
    }
};
