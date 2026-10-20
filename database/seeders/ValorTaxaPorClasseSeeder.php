<?php

namespace Database\Seeders;

use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\ValorTaxaPorClasse;
use Illuminate\Database\Seeder;

class ValorTaxaPorClasseSeeder extends Seeder
{
    public function run(): void
    {
        $anoActivo = AnoLectivo::where('ativo', true)->first();

        if (!$anoActivo) {
            $this->command->warn('⚠️  Nenhum ano lectivo ativo. Cria um primeiro.');
            return;
        }

        $this->command->info("📅 Ano lectivo ativo: {$anoActivo->designacao}");

        // Valores base por classe (Angola)
        $valoresBase = [
            // Primário (1ª a 6ª)
            '1ª Classe' => ['matricula_novo' => 15000, 'inscricao' => 5000,  'propina' => 8000,  'renovacao' => 8000],
            '2ª Classe' => ['matricula_novo' => 15000, 'inscricao' => 5000,  'propina' => 8000,  'renovacao' => 8000],
            '3ª Classe' => ['matricula_novo' => 15000, 'inscricao' => 5000,  'propina' => 8000,  'renovacao' => 8000],
            '4ª Classe' => ['matricula_novo' => 15000, 'inscricao' => 5000,  'propina' => 8000,  'renovacao' => 8000],
            '5ª Classe' => ['matricula_novo' => 20000, 'inscricao' => 7000,  'propina' => 10000, 'renovacao' => 10000],
            '6ª Classe' => ['matricula_novo' => 20000, 'inscricao' => 7000,  'propina' => 10000, 'renovacao' => 10000],
            // I Ciclo (7ª a 9ª)
            '7ª Classe' => ['matricula_novo' => 25000, 'inscricao' => 10000, 'propina' => 15000, 'renovacao' => 15000],
            '8ª Classe' => ['matricula_novo' => 25000, 'inscricao' => 10000, 'propina' => 15000, 'renovacao' => 15000],
            '9ª Classe' => ['matricula_novo' => 25000, 'inscricao' => 10000, 'propina' => 15000, 'renovacao' => 15000],
            // II Ciclo (10ª a 12ª)
            '10ª Classe' => ['matricula_novo' => 40000, 'inscricao' => 15000, 'propina' => 20000, 'renovacao' => 20000],
            '11ª Classe' => ['matricula_novo' => 40000, 'inscricao' => 15000, 'propina' => 20000, 'renovacao' => 20000],
            '12ª Classe' => ['matricula_novo' => 40000, 'inscricao' => 15000, 'propina' => 20000, 'renovacao' => 20000],
        ];

        $criados = 0;
        $ignorados = 0;

        foreach ($valoresBase as $nomeClasse => $valores) {
            $classe = Classe::where('nome', $nomeClasse)->first();

            if (!$classe) {
                $this->command->warn("⚠️  Classe '{$nomeClasse}' não encontrada. Ignorada.");
                $ignorados++;
                continue;
            }

            foreach ($valores as $tipo => $valor) {
                ValorTaxaPorClasse::updateOrCreate(
                    [
                        'tipo' => $tipo,
                        'classe_id' => $classe->id,
                        'ano_lectivo_id' => $anoActivo->id,
                    ],
                    ['valor' => $valor]
                );
                $criados++;
            }
        }

        $this->command->info("✅ {$criados} valores de taxas criados/atualizados.");
        if ($ignorados > 0) {
            $this->command->warn("⚠️  {$ignorados} classes ignoradas (não existem).");
        }
    }
}