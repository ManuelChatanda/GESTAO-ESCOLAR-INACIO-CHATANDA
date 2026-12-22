<?php

namespace App\Services;

use App\Models\Classe;
use App\Models\Configuracao;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use Illuminate\Support\Collection;

class CalculadoraResultadoAnual
{
    private const PERIODOS = ['1_trimestre', '2_trimestre', '3_trimestre'];

    public const CLASSES_EXAME = [6, 9, 12];

    public const TRANSICAO_CONDICIONAL = 'Transita condicionalmente';

    public static function temExame(int $ordemClasse, bool $disciplinaComExame): bool
    {
        return $disciplinaComExame && in_array($ordemClasse, self::CLASSES_EXAME, true);
    }

    public static function pesoExame(int $ordemClasse): float
    {
        return $ordemClasse === 12 ? 0.5 : 0.4;
    }

    /**
     * Média final da disciplina, arredondada à unidade.
     *
     * Com Exame Nacional: MFED = peso × MT3 + peso × Exame.
     * Sem Exame Nacional (também nas classes de exame): MFD = (MT1 + MT2 + MT3) / 3.
     * Devolve null enquanto faltar alguma das notas.
     */
    public static function mediaFinal(
        int $ordemClasse,
        bool $disciplinaComExame,
        mixed $mt1,
        mixed $mt2,
        mixed $mt3,
        mixed $exame = null
    ): ?float {
        if ($mt1 === null || $mt2 === null || $mt3 === null) {
            return null;
        }

        if (! self::temExame($ordemClasse, $disciplinaComExame)) {
            return round(((float) $mt1 + (float) $mt2 + (float) $mt3) / 3);
        }

        if ($exame === null) {
            return null;
        }

        $peso = self::pesoExame($ordemClasse);

        // O arredondamento intermédio elimina o erro de vírgula flutuante em valores x,5.
        return round(round((1 - $peso) * (float) $mt3 + $peso * (float) $exame, 4));
    }

    public function paraMatricula(Matricula $matricula, CalculadoraNotas $calculadora): array
    {
        return $this->paraMatriculas(collect([$matricula]), $calculadora)->get($matricula->id);
    }

    /**
     * Resultado anual de cada matrícula, com a média final de cada disciplina em 'finais'.
     * É a única origem usada pela pauta, mini-pauta, resultados e confirmação.
     */
    public function paraMatriculas(Collection $matriculas, CalculadoraNotas $calculadora): Collection
    {
        $matriculas->each(fn (Matricula $m) => $m->loadMissing('turma.classe.nivelEnsino', 'turma.curso', 'anoLectivo'));

        $regras = Configuracao::regrasDeAvaliacao();
        $faltas = $regras['faltas'] ? app(VerificadorFaltas::class)->motivos($matriculas) : [];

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

        return $matriculas->mapWithKeys(function (Matricula $matricula) use ($calculadora, $disciplinasPorTurma, $notas, $classes, $regras, $faltas) {
            $turma = $matricula->turma;
            $ordemClasse = (int) ($turma?->classe?->ordem ?? 0);
            $criterios = $calculadora->criterios($turma?->classe?->nivelEnsino?->nome, $ordemClasse ?: null);

            $notasMatricula = $notas->get($matricula->id, collect())
                ->keyBy(fn (Nota $n) => "{$n->disciplina_id}:{$n->periodo}");

            $dadosDisciplinas = ($disciplinasPorTurma[$turma?->id] ?? collect())
                ->map(fn (Disciplina $d) => [
                    'id' => $d->id,
                    'nome' => $d->nome,
                    'portugues' => $d->isLinguaPortuguesa(),
                    'matematica' => $d->isMatematica(),
                    'especifica' => $d->isEspecifica(),
                    'recurso' => $notasMatricula->get("{$d->id}:3_trimestre")?->recurso,
                    'tem_exame' => $d->tem_exame,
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
                $criterios['aprovacao'],
                $regras + ['motivo_faltas' => $faltas[$matricula->id] ?? null]
            );
            $finais = $criterios['qualitativo'] ? [] : $this->finais($dadosDisciplinas, $ordemClasse, $resultado['recurso'] ?? []);

            return [$matricula->id => ['finais' => $finais] + $this->completarResultado(
                $resultado,
                $ordemClasse,
                $turma?->classe_id,
                $turma?->classe?->nome,
                $classes->get($ordemClasse + 1)
            )];
        });
    }

    /**
     * @return array<int, array{media: ?float, recurso: bool}>
     */
    private function finais(array $disciplinas, int $ordemClasse, array $emRecurso): array
    {
        $finais = [];
        foreach ($disciplinas as $d) {
            $comRecurso = in_array($d['id'], $emRecurso, true) && $d['recurso'] !== null;
            $finais[$d['id']] = [
                'media' => $comRecurso
                    ? round((float) $d['recurso'])
                    : self::mediaFinal(
                        $ordemClasse,
                        $d['tem_exame'],
                        $d['trimestres'][0]['media'],
                        $d['trimestres'][1]['media'],
                        $d['trimestres'][2]['media'],
                        $d['trimestres'][2]['exame']
                    ),
                'recurso' => $comRecurso,
            ];
        }

        return $finais;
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
        ?int $limiteAprovacao = null,
        array $regras = []
    ): array {
        if ($disciplinas === []) {
            return $this->pendente('Não há disciplinas para avaliar.');
        }

        if (! empty($regras['motivo_faltas'])) {
            return $this->proposta('repete', $regras['motivo_faltas']);
        }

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

            // ---- quantitativo ----
            [$mt1, $mt2, $mt3] = array_map(fn ($t) => $t['media'] ?? null, $trimestres);
            $exame = $trimestres[2]['exame'] ?? null;
            $comExame = (bool) ($disciplina['tem_exame'] ?? true);

            if ($mt1 === null || $mt2 === null || $mt3 === null) {
                return $this->pendente("Faltam as médias trimestrais de \"{$disciplina['nome']}\".");
            }
            if (self::temExame($ordemClasse, $comExame) && $exame === null) {
                return $this->pendente("Falta a nota do Exame Nacional de \"{$disciplina['nome']}\".");
            }

            $mediaAnual = self::mediaFinal($ordemClasse, $comExame, $mt1, $mt2, $mt3, $exame);

            $limite = $limiteAprovacao ?? ($ordemClasse <= 6 ? 5 : 10);
            if ($mediaAnual < $limite) {
                $insuficientes[] = ['media' => $mediaAnual] + $disciplina;
            }
        }

        $emRecurso = [];
        if (! empty($regras['recurso']) && ! $qualitativo && $this->admiteRecurso($ordemClasse, $insuficientes)) {
            $emRecurso = array_column($insuficientes, 'id');
            $porFazer = array_filter($insuficientes, fn ($d) => ($d['recurso'] ?? null) === null);

            if ($porFazer !== []) {
                return $this->pendente('Vai a Exame de Recurso em: '.implode(', ', array_column($porFazer, 'nome')).'.')
                    + ['recurso' => $emRecurso];
            }

            $insuficientes = array_values(array_filter(
                $insuficientes,
                fn ($d) => round((float) $d['recurso']) < ($limiteAprovacao ?? ($ordemClasse <= 6 ? 5 : 10))
            ));
        }

        if (! empty($regras['condicional']) && $this->admiteTransicaoCondicional($ordemClasse, $insuficientes)) {
            return $this->proposta('transita', self::TRANSICAO_CONDICIONAL.', com Exame Extraordinário até ao I Trimestre em: '
                .implode(', ', array_column($insuficientes, 'nome')).'.');
        }

        return $this->decidir($ordemClasse, $insuficientes) + ['recurso' => $emRecurso];
    }

    /** Decreto Executivo n.º 106/26, artigo 33.º, n.os 5, 7 e 8. */
    private function admiteRecurso(int $ordemClasse, array $negativas): bool
    {
        [$maximo, $minimo] = match ($ordemClasse) {
            6 => [2, 3],
            9, 12 => [3, 6],
            default => [0, 0],
        };

        if ($negativas === [] || count($negativas) > $maximo || min(array_column($negativas, 'media')) < $minimo) {
            return false;
        }

        [$portugues, $matematica, $especificas] = $this->perfil($negativas);

        if ($ordemClasse === 12) {
            return ! ($portugues && $matematica && $especificas >= 1)
                && ! (($portugues || $matematica) && $especificas >= 2);
        }

        return ! ($portugues && $matematica);
    }

    /** Decreto Executivo n.º 106/26, artigo 23.º, n.os 2 e 10. */
    private function admiteTransicaoCondicional(int $ordemClasse, array $negativas): bool
    {
        $maximo = match ($ordemClasse) {
            7, 8 => 2,
            10, 11 => 3,
            default => 0,
        };

        if ($negativas === [] || count($negativas) > $maximo || min(array_column($negativas, 'media')) < 7) {
            return false;
        }

        [$portugues, $matematica, $especificas] = $this->perfil($negativas);

        return $ordemClasse <= 8
            ? ! ($portugues && $matematica)
            : ! ($portugues && $especificas >= 2);
    }

    private function perfil(array $negativas): array
    {
        return [
            in_array(true, array_column($negativas, 'portugues'), true),
            in_array(true, array_column($negativas, 'matematica'), true),
            count(array_filter(array_column($negativas, 'especifica'))),
        ];
    }

    private function decidir(int $ordemClasse, array $insuficientes): array
    {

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