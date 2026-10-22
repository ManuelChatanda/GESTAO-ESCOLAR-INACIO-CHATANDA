<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            NivelEnsinoSeeder::class,   // ← ANTES do ClasseSeeder
            AnoLectivoSeeder::class,
            ClasseSeeder::class,        // ← precisa dos níveis
            DisciplinaSeeder::class,
            CursoSeeder::class,         // ← pode ser depois
            ValorTaxaPorClasseSeeder::class,
        ]);
    }
}