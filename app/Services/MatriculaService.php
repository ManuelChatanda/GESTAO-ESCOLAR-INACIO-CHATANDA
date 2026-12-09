<?php

namespace App\Services;

use App\Models\Aluno;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Turma;
use App\Models\ValorTaxaPorClasse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MatriculaService
{
    public function emitirTaxasDaMatricula(
        Matricula $matricula,
        ?string $dataVencimento = null
    ): array {
        $dataVencimento = $dataVencimento 
            ?? $matricula->data_matricula->copy()->addDays(7)->toDateString();

        $fees = [];

        DB::transaction(function () use ($matricula, $dataVencimento, &$fees) {
            $matricula->loadMissing(['aluno', 'turma', 'anoLectivo']);

            $aluno = $matricula->aluno;
            $turma = $matricula->turma;
            $classeId = $turma->classe_id;
            $anoLectivoId = $matricula->ano_lectivo_id;

            // 1. Taxas administrativas conforme o tipo
            $fees = array_merge(
                $fees,
                $this->emitirTaxasAdministrativas(
                    $matricula, $aluno, $classeId, $anoLectivoId, $dataVencimento
                )
            );

            // 2. 1ª Mensalidade (adiantamento)
            $adiantamento = $this->emitirPrimeiraMensalidade(
                $matricula, $classeId, $anoLectivoId, $dataVencimento
            );

            if ($adiantamento) {
                $fees[] = $adiantamento;
            }
        });

        return $fees;
    }

    protected function emitirTaxasAdministrativas(
        Matricula $matricula,
        Aluno $aluno,
        int $classeId,
        int $anoLectivoId,
        string $dataVencimento
    ): array {
        $tipos = match ($aluno->tipo_aluno) {
            'novo' => [
                'matricula_novo',
                'inscricao',
                'cartao_estudante',
                'transporte',
                'uniforme',
            ],
            'transferido' => ['matricula_transferido'],
            'antigo', 'concluinte' => ['renovacao', 'cartao_estudante'],
            default => [],
        };

        $fees = [];

        foreach ($tipos as $tipo) {
            $existe = Mensalidade::where('matricula_id', $matricula->id)
                ->where('tipo', $tipo)
                ->exists();

            if ($existe) continue;

            $valor = ValorTaxaPorClasse::valorPara($tipo, $classeId, $anoLectivoId);

            if ($valor <= 0) {
                Log::warning("Valor não configurado para {$tipo}, classe {$classeId}");
                continue;
            }

            $fees[] = Mensalidade::create([
                'matricula_id' => $matricula->id,
                'mes' => $matricula->mes_adiantado ?? now()->month,
                'ano' => $matricula->ano_adiantado ?? now()->year,
                'tipo' => $tipo,
                'origem' => $matricula->tipo_operacao,
                'is_adiantamento' => false,
                'descricao' => $this->descricaoTaxa($tipo),
                'valor' => $valor,
                'estado' => 'pendente',
                'data_vencimento' => $dataVencimento,
            ]);
        }

        return $fees;
    }

    protected function emitirPrimeiraMensalidade(
        Matricula $matricula,
        int $classeId,
        int $anoLectivoId,
        string $dataVencimento
    ): ?Mensalidade {
        $mes = $matricula->mes_adiantado ?? now()->month;
        $ano = $matricula->ano_adiantado ?? now()->year;

        $existe = Mensalidade::where('matricula_id', $matricula->id)
            ->where('tipo', 'propina')
            ->where('mes', $mes)
            ->where('ano', $ano)
            ->exists();

        if ($existe) return null;

        $valor = ValorTaxaPorClasse::valorPara('propina', $classeId, $anoLectivoId);

        if ($valor <= 0) {
            Log::warning("Valor da propina não configurado para classe {$classeId}");
            return null;
        }

        return Mensalidade::create([
            'matricula_id' => $matricula->id,
            'mes' => $mes,
            'ano' => $ano,
            'tipo' => 'propina',
            'origem' => $matricula->tipo_operacao,
            'is_adiantamento' => true,
            'descricao' => 'Propina ' . $this->nomeMes($mes) . ' ' . $ano . ' (adiantamento)',
            'valor' => $valor,
            'estado' => 'pendente',
            'data_vencimento' => $dataVencimento,
        ]);
    }

    protected function descricaoTaxa(string $tipo): string
    {
        return match ($tipo) {
            'matricula_novo' => 'Taxa de Matrícula',
            'matricula_transferido' => 'Taxa de Matrícula (Transferido)',
            'inscricao' => 'Taxa de Inscrição',
            'cartao_estudante' => 'Cartão de estudante',
            'transporte' => 'Transporte',
            'uniforme' => 'Uniforme',
            'renovacao' => 'Taxa de Confirmação/Renovação',
            default => ucfirst(str_replace('_', ' ', $tipo)),
        };
    }

    public function nomeMes(int $mes): string
    {
        return [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
            4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
            7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
            10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ][$mes] ?? '';
    }
}