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

    public function paraMatricula(Matricula $matricula, CalculadoraNotas $calculadora): array
    {
        return $this->paraMatriculas(collect([$matricula]), $calculadora)->get($matricula->id);
    }

    public function paraMatriculas(Collection $matriculas, CalculadoraNotas $calculadora): Collection
    {
        $matriculas->each(fn (Matricula $matricula) => $matricula->loadMissing(
            'turma.classe.nivelEnsino',
            'turma.curso'
        ));
        $turmas = $matriculas->pluck('turma')->filter()->unique('id');
        $disciplinasPorTurma = [];

        foreach ($turmas as $turma) {
            $disciplinasQuery = Disciplina::where('classe_id', $turma->classe_id);
            if ($turma->curso_id) {
                $disciplinasQuery->where(fn ($query) => $query
                    ->whereNull('curso_id')
                    ->orWhere('curso_id', $turma->curso_id));
            } else {
                $disciplinasQuery->whereNull('curso_id');
            }
            $disciplinasPorTurma[$turma->id] = $disciplinasQuery->orderBy('nome')->get();
        }

        $disciplinasIds = collect($disciplinasPorTurma)->flatten()->pluck('id')->unique();
        $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
            ->whereIn('disciplina_id', $disciplinasIds)
            ->whereIn('periodo', self::PERIODOS)
            ->get()
            ->groupBy('matricula_id');
        $ordens = $turmas->pluck('classe.ordem')->filter()->map(fn ($ordem) => (int) $ordem)->unique();
        $classes = Classe::whereIn('ordem', $ordens->flatMap(fn ($ordem) => [$ordem, $ordem + 1]))
            ->get(['id', 'nome', 'ordem'])
            ->keyBy('ordem');

        return $matriculas->mapWithKeys(function (Matricula $matricula) use (
            $calculadora,
            $disciplinasPorTurma,
            $notas,
            $classes
        ) {
            $turma = $matricula->turma;
            $ordemClasse = (int) ($turma?->classe?->ordem ?? 0);
            $criterios = $calculadora->criterios(
                $turma?->classe?->nivelEnsino?->nome,
                $ordemClasse ?: null
            );
            $notasMatricula = $notas->get($matricula->id, collect())
                ->keyBy(fn (Nota $nota) => "{$nota->disciplina_id}:{$nota->periodo}");
            $dadosDisciplinas = ($disciplinasPorTurma[$turma?->id] ?? collect())
                ->map(fn (Disciplina $disciplina) => [
                    'nome' => $disciplina->nome,
                    'trimestres' => array_map(function (string $periodo) use ($disciplina, $notasMatricula) {
                        $nota = $notasMatricula->get("{$disciplina->id}:{$periodo}");

                        return [
                            'media' => $nota?->media_final,
                            'classificacao' => $nota?->classificacao_qualitativa,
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
        if (in_array($ordemClasse, [9, 12], true)) {
            $resultado = $this->pendente(
                'O sistema ainda não tem um registo separado do Exame Nacional para confirmar o resultado desta classe.'
            );
        }

        if ($resultado['resultado'] === 'transita' && ! $classeSeguinte) {
            $ordemSeguinte = $ordemClasse + 1;
            $resultado = $this->pendente(
                "A classe seguinte ainda não está cadastrada. Em Classes, cadastre a classe de ordem {$ordemSeguinte}."
            );
        }

        $resultado['classe_destino_id'] = match ($resultado['resultado']) {
            'transita' => $classeSeguinte?->id,
            'repete' => $classeAtualId,
            default => null,
        };
        $resultado['classe_destino'] = match ($resultado['resultado']) {
            'transita' => $classeSeguinte?->nome,
            'repete' => $classeAtualNome,
            default => null,
        };

        return $resultado;
    }

    public function calcular(
        array $disciplinas,
        bool $qualitativo,
        int $ordemClasse,
        ?int $limiteAprovacao = null
    ): array
    {
        if ($disciplinas === []) {
            return $this->pendente('Não há disciplinas para avaliar.');
        }

        $insuficientes = [];

        foreach ($disciplinas as $disciplina) {
            $trimestres = array_values($disciplina['trimestres'] ?? []);

            if (count($trimestres) !== 3) {
                return $this->pendente('Faltam avaliações trimestrais.');
            }

            if ($qualitativo) {
                $classificacoes = array_map(
                    fn (array $trimestre) => strtolower((string) ($trimestre['classificacao'] ?? '')),
                    $trimestres
                );

                if (in_array('', $classificacoes, true)) {
                    return $this->pendente('Faltam classificações qualitativas em uma ou mais disciplinas.');
                }

                if (array_diff($classificacoes, ['excelente', 'bom', 'suficiente', 'insuficiente']) !== []) {
                    return $this->pendente('Há uma classificação qualitativa que não é reconhecida para esta escala.');
                }

                if (in_array('insuficiente', $classificacoes, true)) {
                    $insuficientes[] = $disciplina['nome'];
                }

                continue;
            }

            $notas = array_map(fn (array $trimestre) => $trimestre['media'] ?? null, $trimestres);

            if (in_array(null, $notas, true)) {
                return $this->pendente('Faltam médias trimestrais em uma ou mais disciplinas.');
            }

            $mediaAnual = round(array_sum(array_map('floatval', $notas)) / 3);
            $limite = $limiteAprovacao ?? ($ordemClasse <= 6 ? 5 : 10);

            if ($mediaAnual < $limite) {
                $insuficientes[] = [
                    'nome' => $disciplina['nome'],
                    'media' => $mediaAnual,
                ];
            }
        }

        if ($ordemClasse >= 1 && $ordemClasse <= 6) {
            return $insuficientes === []
                ? $this->proposta('transita', 'Todas as disciplinas atingem o mínimo na leitura trimestral.')
                : $this->proposta('repete', 'Há pelo menos uma disciplina abaixo do mínimo na leitura trimestral.');
        }

        if (in_array($ordemClasse, [7, 8], true)) {
            return $this->propostaSemNegativas($insuficientes);
        }

        if ($ordemClasse === 9) {
            return $insuficientes === []
                ? $this->proposta('transita', 'Todas as disciplinas atingem 10 valores.')
                : $this->proposta('repete', 'Há disciplinas abaixo de 10 valores.');
        }

        if (in_array($ordemClasse, [10, 11], true)) {
            return $this->propostaSemNegativas($insuficientes);
        }

        if ($ordemClasse === 12) {
            return $insuficientes === []
                ? $this->proposta('conclui', 'Todas as disciplinas atingem 10 valores.')
                : $this->proposta('repete', 'Há disciplinas abaixo de 10 valores.');
        }

        return $this->pendente('A regra desta classe ainda não está configurada.');
    }

    private function propostaSemNegativas(array $insuficientes): array
    {
        if ($insuficientes !== []) {
            $nomes = array_map(
                fn ($disciplina) => is_array($disciplina) ? $disciplina['nome'] : $disciplina,
                $insuficientes
            );

            return $this->proposta(
                'repete',
                'Não atingiu a positiva em todas as disciplinas. Abaixo da positiva: '.implode(', ', $nomes).'.'
            );
        }

        return $this->proposta('transita', 'Atingiu a positiva em todas as disciplinas.');
    }

    private function proposta(string $resultado, string $motivo): array
    {
        return [
            'resultado' => $resultado,
            'motivo' => $motivo,
        ];
    }

    private function pendente(string $motivo): array
    {
        return [
            'resultado' => 'pendente',
            'motivo' => $motivo,
        ];
    }
}
