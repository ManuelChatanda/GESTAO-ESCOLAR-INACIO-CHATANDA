<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use Illuminate\Support\Collection;

class CalculadoraResultadoAnual
{
    private const PERIODOS = ['1_trimestre', '2_trimestre', '3_trimestre'];

    public const CLASSES_EXAME = [6, 9, 12];

    public function paraMatricula(Matricula $matricula, CalculadoraNotas $calculadora): array
    {
        return $this->paraMatriculas(collect([$matricula]), $calculadora)->get($matricula->id);
    }

    public function paraMatriculas(Collection $matriculas, CalculadoraNotas $calculadora): Collection
    {
        $matriculas->each(fn (Matricula $m) => $m->loadMissing('turma.classe.nivelEnsino', 'turma.curso'));

        $turmas = $matriculas->pluck('turma')->filter()->unique('id');
        $disciplinasPorTurma = [];

        foreach ($turmas as $turma) {
            $q = Disciplina::where('classe_id', $turma->classe_id);
            if ($turma->curso_id) {
                $q->where(fn ($x) => $x->whereNull('curso_id')->orWhere('curso_id', $turma->curso_id));
            } else {
                $q->whereNull('curso_id');
            }
            $disciplinasPorTurma[$turma->id] = $q->orderBy('nome')->get();
        }

        $disciplinasIds = collect($disciplinasPorTurma)->flatten()->pluck('id')->unique();

        $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
            ->whereIn('disciplina_id', $disciplinasIds)
            ->whereIn('periodo', self::PERIODOS)
            ->get()
            ->groupBy('matricula_id');

        $ordens = $turmas->pluck('classe.ordem')->filter()->map(fn ($o) => (int) $o)->unique();
        $classes = Classe::whereIn('ordem', $ordens->flatMap(fn ($o) => [$o, $o + 1]))
            ->get(['id', 'nome', 'ordem'])
            ->keyBy('ordem');

        return $matriculas->mapWithKeys(function (Matricula $matricula) use ($calculadora, $disciplinasPorTurma, $notas, $classes) {
            $turma = $matricula->turma;
            $ordemClasse = (int) ($turma?->classe?->ordem ?? 0);
            $criterios = $calculadora->criterios($turma?->classe?->nivelEnsino?->nome, $ordemClasse ?: null);

            $notasMatricula = $notas->get($matricula->id, collect())
                ->keyBy(fn (Nota $n) => "{$n->disciplina_id}:{$n->periodo}");

            $dadosDisciplinas = ($disciplinasPorTurma[$turma?->id] ?? collect())
                ->map(fn (Disciplina $d) => [
                    'nome' => $d->nome,
                    'trimestres' => array_map(function (string $p) use ($d, $notasMatricula) {
                        $n = $notasMatricula->get("{$d->id}:{$p}");
                        return [
                            'media'         => $n?->media_final,
                            'classificacao' => $n?->classificacao_qualitativa,
                            'exame'         => $n?->exame,
                        ];
                    }, self::PERIODOS),
                ])->all();

            $resultado = $this->calcular(
                $dadosDisciplinas,
                $criterios['qualitativo'],
                $ordemClasse,
                $criterios['aprovacao']
            );

            return [$matricula->id => $this->completarResultado(
                $resultado,
                $ordemClasse,
                $turma?->classe_id,
                $turma?->classe?->nome,
                $classes->get($ordemClasse + 1)
            )];
        });
    }

    public function completarResultado(
        array $resultado,
        int $ordemClasse,
        ?int $classeAtualId,
        ?string $classeAtualNome,
        ?Classe $classeSeguinte
    ): array {
        if ($resultado['resultado'] === 'transita' && ! $classeSeguinte) {
            $resultado = $this->pendente(
                'A classe seguinte ainda não está cadastrada. Em Classes, cadastre a classe de ordem ' . ($ordemClasse + 1) . '.'
            );
        }

        $resultado['classe_destino_id'] = match ($resultado['resultado']) {
            'transita' => $classeSeguinte?->id,
            'repete'   => $classeAtualId,
            default    => null,
        };
        $resultado['classe_destino'] = match ($resultado['resultado']) {
            'transita' => $classeSeguinte?->nome,
            'repete'   => $classeAtualNome,
            default    => null,
        };

        return $resultado;
    }

    public function calcular(
        array $disciplinas,
        bool $qualitativo,
        int $ordemClasse,
        ?int $limiteAprovacao = null
    ): array {
        if ($disciplinas === []) {
            return $this->pendente('Não há disciplinas para avaliar.');
        }

        $isExame   = in_array($ordemClasse, self::CLASSES_EXAME, true);
        $pesoExame = $isExame ? ($ordemClasse === 12 ? 0.5 : 0.4) : 0.0;
        $pesoMT3   = 1 - $pesoExame;

        $insuficientes = [];

        foreach ($disciplinas as $disciplina) {
            $trimestres = array_values($disciplina['trimestres'] ?? []);

            if (count($trimestres) !== 3) {
                return $this->pendente('Faltam avaliações trimestrais.');
            }

            // ---- qualitativo ----
            if ($qualitativo) {
                $classificacoes = array_map(
                    fn ($t) => strtolower((string) ($t['classificacao'] ?? '')),
                    $trimestres
                );
                if (in_array('', $classificacoes, true)) {
                    return $this->pendente('Faltam classificações qualitativas em uma ou mais disciplinas.');
                }
                if (array_diff($classificacoes, ['excelente', 'bom', 'suficiente', 'insuficiente']) !== []) {
                    return $this->pendente('Há uma classificação qualitativa não reconhecida para esta escala.');
                }
                if (in_array('insuficiente', $classificacoes, true)) {
                    $insuficientes[] = $disciplina['nome'];
                }
                continue;
            }

            // ---- classe de exame: MT1, MT2, MT3 são media_final; MFED = peso×MT3 + pesoExame×Exame ----
            if ($isExame) {
                $mt1   = $trimestres[0]['media'] ?? null;
                $mt2   = $trimestres[1]['media'] ?? null;
                $mt3   = $trimestres[2]['media'] ?? null;
                $exame = $trimestres[2]['exame'] ?? null;

                if ($mt1 === null || $mt2 === null || $mt3 === null) {
                    return $this->pendente("Faltam as médias trimestrais de \"{$disciplina['nome']}\".");
                }
                if ($exame === null) {
                    return $this->pendente("Falta a nota do Exame Nacional de \"{$disciplina['nome']}\".");
                }

                $mediaAnual = round($pesoMT3 * (float) $mt3 + $pesoExame * (float) $exame);
            }
            // ---- transição: média simples dos 3 trimestres ----
            else {
                $notas = array_map(fn ($t) => $t['media'] ?? null, $trimestres);
                if (in_array(null, $notas, true)) {
                    return $this->pendente('Faltam médias trimestrais em uma ou mais disciplinas.');
                }
                $mediaAnual = round(array_sum(array_map('floatval', $notas)) / 3);
            }

            $limite = $limiteAprovacao ?? ($ordemClasse <= 6 ? 5 : 10);
            if ($mediaAnual < $limite) {
                $insuficientes[] = ['nome' => $disciplina['nome'], 'media' => $mediaAnual];
            }
        }

        if ($ordemClasse >= 1 && $ordemClasse <= 6) {
            return $insuficientes === []
                ? $this->proposta('transita', 'Todas as disciplinas atingem o mínimo.')
                : $this->proposta('repete', 'Há pelo menos uma disciplina abaixo do mínimo.');
        }
        if (in_array($ordemClasse, [7, 8], true)) {
            return $this->propostaSemNegativas($insuficientes);
        }
        if ($ordemClasse === 9) {
            return $insuficientes === []
                ? $this->proposta('transita', 'Todas as disciplinas atingem 10 valores (com exame).')
                : $this->proposta('repete', 'Há disciplinas abaixo de 10 valores (com exame).');
        }
        if (in_array($ordemClasse, [10, 11], true)) {
            return $this->propostaSemNegativas($insuficientes);
        }
        if ($ordemClasse === 12) {
            return $insuficientes === []
                ? $this->proposta('conclui', 'Todas as disciplinas atingem 10 valores (com exame).')
                : $this->proposta('repete', 'Há disciplinas abaixo de 10 valores (com exame).');
        }

        return $this->pendente('A regra desta classe ainda não está configurada.');
    }

    private function propostaSemNegativas(array $insuficientes): array
    {
        if ($insuficientes !== []) {
            $nomes = array_map(fn ($d) => is_array($d) ? $d['nome'] : $d, $insuficientes);
            return $this->proposta('repete', 'Não atingiu a positiva em todas as disciplinas. Abaixo da positiva: ' . implode(', ', $nomes) . '.');
        }
        return $this->proposta('transita', 'Atingiu a positiva em todas as disciplinas.');
    }

    private function proposta(string $r, string $m): array { return ['resultado' => $r, 'motivo' => $m]; }
    private function pendente(string $m): array { return ['resultado' => 'pendente', 'motivo' => $m]; }
}