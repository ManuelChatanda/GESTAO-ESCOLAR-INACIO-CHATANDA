<?php

namespace Database\Seeders;

use App\Models\Curso;
use Illuminate\Database\Seeder;

class CursoSeeder extends Seeder
{
    public function run(): void
    {
        $cursos = [
            ['nome' => 'Informática', 'codigo' => 'INF'],
            ['nome' => 'Contabilidade e Gestão', 'codigo' => 'CTB'],
            ['nome' => 'Ciências Físicas e Biológicas', 'codigo' => 'CFB'],
            ['nome' => 'Ciências Económicas e Jurídicas', 'codigo' => 'CEJ'],
            ['nome' => 'Electrónica e Telecomunicações', 'codigo' => 'ELE'],
            ['nome' => 'Construção Civil', 'codigo' => 'CCV'],
            ['nome' => 'Formação de Professores', 'codigo' => 'FPR'],
            ['nome' => 'Administração Pública', 'codigo' => 'APU'],
        ];

        foreach ($cursos as $c) {
            Curso::updateOrCreate(
                ['codigo' => $c['codigo']],
                ['nome' => $c['nome'], 'ativo' => true]
            );
        }
    }
}