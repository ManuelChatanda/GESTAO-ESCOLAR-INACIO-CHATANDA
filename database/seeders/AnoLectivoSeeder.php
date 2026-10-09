<?php

namespace Database\Seeders;

use App\Models\AnoLectivo;
use Illuminate\Database\Seeder;

class AnoLectivoSeeder extends Seeder
{
    public function run(): void
    {
        AnoLectivo::updateOrCreate(
            ['designacao' => '2025/2026'],
            [
                'data_inicio' => '2025-09-01',
                'data_fim' => '2026-07-31',
                'ativo' => true,
            ]
        );
    }
}