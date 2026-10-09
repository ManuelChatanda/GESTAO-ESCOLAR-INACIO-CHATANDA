<?php

namespace Database\Seeders;

use App\Models\NivelEnsino;
use Illuminate\Database\Seeder;

class NivelEnsinoSeeder extends Seeder
{
    public function run(): void
    {
        $niveis = [
            ['nome' => 'Ensino Primário', 'ordem' => 1],
            ['nome' => 'I Ciclo', 'ordem' => 2],
            ['nome' => 'II Ciclo', 'ordem' => 3],
        ];

        foreach ($niveis as $n) {
            NivelEnsino::updateOrCreate(['nome' => $n['nome']], $n);
        }
    }
}