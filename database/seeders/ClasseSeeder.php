<?php

namespace Database\Seeders;

use App\Models\Classe;
use App\Models\NivelEnsino;
use Illuminate\Database\Seeder;

class ClasseSeeder extends Seeder
{
    public function run(): void
    {
        $primario = NivelEnsino::where('nome', 'Ensino Primário')->first();
        $iCiclo   = NivelEnsino::where('nome', 'I Ciclo')->first();
        $iiCiclo  = NivelEnsino::where('nome', 'II Ciclo')->first();

        $classes = [
            ['nome' => '1ª Classe',  'ordem' => 1,  'nivel_ensino_id' => $primario?->id],
            ['nome' => '2ª Classe',  'ordem' => 2,  'nivel_ensino_id' => $primario?->id],
            ['nome' => '3ª Classe',  'ordem' => 3,  'nivel_ensino_id' => $primario?->id],
            ['nome' => '4ª Classe',  'ordem' => 4,  'nivel_ensino_id' => $primario?->id],
            ['nome' => '5ª Classe',  'ordem' => 5,  'nivel_ensino_id' => $primario?->id],
            ['nome' => '6ª Classe',  'ordem' => 6,  'nivel_ensino_id' => $primario?->id],
            ['nome' => '7ª Classe',  'ordem' => 7,  'nivel_ensino_id' => $iCiclo?->id],
            ['nome' => '8ª Classe',  'ordem' => 8,  'nivel_ensino_id' => $iCiclo?->id],
            ['nome' => '9ª Classe',  'ordem' => 9,  'nivel_ensino_id' => $iCiclo?->id],
            ['nome' => '10ª Classe', 'ordem' => 10, 'nivel_ensino_id' => $iiCiclo?->id],
            ['nome' => '11ª Classe', 'ordem' => 11, 'nivel_ensino_id' => $iiCiclo?->id],
            ['nome' => '12ª Classe', 'ordem' => 12, 'nivel_ensino_id' => $iiCiclo?->id],
            ['nome' => '13ª Classe', 'ordem' => 13, 'nivel_ensino_id' => $iiCiclo?->id],
        ];

        foreach ($classes as $classe) {
            Classe::updateOrCreate(['nome' => $classe['nome']], $classe);
        }
    }
}