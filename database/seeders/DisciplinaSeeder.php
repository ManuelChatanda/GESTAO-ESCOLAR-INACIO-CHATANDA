<?php

namespace Database\Seeders;

use App\Models\Disciplina;
use Illuminate\Database\Seeder;

class DisciplinaSeeder extends Seeder
{
    public function run(): void
    {
        $disciplinas = [
            ['nome' => 'Língua Portuguesa', 'codigo' => 'LP'],
            ['nome' => 'Matemática', 'codigo' => 'MAT'],
            ['nome' => 'Ciências da Natureza', 'codigo' => 'CN'],
            ['nome' => 'Ciências Sociais', 'codigo' => 'CS'],
            ['nome' => 'Educação Moral e Cívica', 'codigo' => 'EMC'],
            ['nome' => 'Educação Física', 'codigo' => 'EF'],
            ['nome' => 'Educação Visual e Plástica', 'codigo' => 'EVP'],
            ['nome' => 'Língua Inglesa', 'codigo' => 'ING'],
            ['nome' => 'Língua Francesa', 'codigo' => 'FRA'],
            ['nome' => 'Física', 'codigo' => 'FIS'],
            ['nome' => 'Química', 'codigo' => 'QUI'],
            ['nome' => 'Biologia', 'codigo' => 'BIO'],
            ['nome' => 'História', 'codigo' => 'HIS'],
            ['nome' => 'Geografia', 'codigo' => 'GEO'],
            ['nome' => 'Filosofia', 'codigo' => 'FIL'],
            ['nome' => 'Informática', 'codigo' => 'INF'],
        ];

        foreach ($disciplinas as $disciplina) {
            Disciplina::updateOrCreate(['codigo' => $disciplina['codigo']], $disciplina);
        }
    }
}