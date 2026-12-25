<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\PautaFechamento;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Services\CalculadoraNotas;
use App\Services\CalculadoraResultadoAnual;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PautaController extends Controller
{
    private const PERIODOS = [
        '1_trimestre' => '1.º Trimestre',
        '2_trimestre' => '2.º Trimestre',
        '3_trimestre' => '3.º Trimestre',
    ];

    public function index(Request $request)
    {
        $request->validate(['turma_id' => ['nullable', 'integer', 'exists:turmas,id']]);
        $turmas = Turma::with(['classe', 'anoLectivo'])->orderBy('nome')->get();
        $turmaSelecionada = $request->filled('turma_id')
            ? $turmas->firstWhere('id', $request->integer('turma_id'))
            : null;
        abort_if($request->filled('turma_id') && ! $turmaSelecionada, 404);

        $quantidadeAlunos = $turmaSelecionada
            ? Matricula::where('turma_id', $turmaSelecionada->id)
                ->where('ano_lectivo_id', $turmaSelecionada->ano_lectivo_id)
                ->where('estado', 'ativa')->count()
            : 0;
        $quantidadeDisciplinas = $turmaSelecionada
            ? $this->disciplinasDaTurma($turmaSelecionada)->count() : 0;

        return view('pautas.index', compact('turmas', 'turmaSelecionada', 'quantidadeAlunos', 'quantidadeDisciplinas'));
    }

    public function pdf(Request $request, CalculadoraResultadoAnual $calculadoraResultado)
    {
        $dados = $request->validate(['turma_id' => ['required', 'integer', 'exists:turmas,id']]);
        $turma = Turma::with(['classe.nivelEnsino', 'curso', 'anoLectivo'])->findOrFail($dados['turma_id']);
        $matriculas = Matricula::with('aluno')
            ->where('turma_id', $turma->id)
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')->porNomeDoAluno()->get();
        $disciplinas = $this->disciplinasDaTurma($turma)->get();
        $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
            ->whereIn('disciplina_id', $disciplinas->pluck('id'))
            ->whereIn('periodo', array_keys(self::PERIODOS))
            ->get()->keyBy(fn (Nota $n) => "{$n->matricula_id}:{$n->disciplina_id}:{$n->periodo}");
        $criterios = app(CalculadoraNotas::class)->criterios(
            $turma->classe?->nivelEnsino?->nome,
            $turma->classe?->ordem === null ? null : (int) $turma->classe->ordem
        );
        $ordemClasse = (int) ($turma->classe?->ordem ?? 0);
        $decisoesConfirmadas = ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
            ->where('confirmado', true)->get()->keyBy('matricula_id');
        $calculadora = app(CalculadoraNotas::class);
        $calculados = $calculadoraResultado->paraMatriculas($matriculas, $calculadora);

        $registos = $matriculas->map(function (Matricula $matricula) use (
            $disciplinas, $notas, $criterios, $calculadora, $calculados, $decisoesConfirmadas
        ) {
            $resultados = [];
            $resultadoAnual = $calculados->get($matricula->id);

            foreach ($disciplinas as $disciplina) {
                $trimestres = [];
                foreach (self::PERIODOS as $periodo => $rotulo) {
                    $nota = $notas->get("{$matricula->id}:{$disciplina->id}:{$periodo}");
                    $trimestres[$periodo] = [
                        'rotulo'        => $rotulo,
                        'media'         => $nota?->media_final,
                        'exame'         => $nota?->exame,
                        'classificacao' => $nota?->classificacao_qualitativa,
                        'apreciacao'    => $nota?->apreciacao_descritiva,
                    ];
                }

                $exame = $trimestres['3_trimestre']['exame'];
                $final = $resultadoAnual['finais'][$disciplina->id] ?? null;
                $mfd = $final['media'] ?? null;

                // Classes qualitativas: tal como na mini-pauta, vale a classificação do 3.º trimestre,
                // depois de os três trimestres estarem classificados.
                $classificacaoFinal = collect($trimestres)->every(fn ($t) => filled($t['classificacao']))
                    ? $trimestres['3_trimestre']['classificacao']
                    : null;

                $resultados[$disciplina->id] = [
                    'trimestres'          => $trimestres,
                    'exame'               => $exame,
                    'media_anual'         => $mfd,
                    'recurso'             => $final['recurso'] ?? false,
                    'classificacao_anual' => $criterios['qualitativo']
                        ? $classificacaoFinal
                        : $calculadora->classificacao($mfd, $criterios['primario']),
                ];
            }

            $decisaoConfirmada = $decisoesConfirmadas->get($matricula->id);
            if ($decisaoConfirmada) {
                $resultadoAnual = [
                    'resultado'         => $decisaoConfirmada->resultado,
                    'motivo'            => $decisaoConfirmada->observacao,
                    'classe_destino_id' => $decisaoConfirmada->classe_seguinte_id,
                    'classe_destino'    => $decisaoConfirmada->classeSeguinte?->nome,
                    'confirmado'        => true,
                ];
            } else {
                $resultadoAnual['confirmado'] = false;
            }

            return [
                'aluno' => $matricula->aluno,
                'resultados' => $resultados,
                'resultado_anual' => $resultadoAnual,
            ];
        });

        $pdf = Pdf::loadView('pautas.pdf', [
            'turma' => $turma,
            'disciplinas' => $disciplinas,
            'registos' => $registos,
            'periodos' => self::PERIODOS,
            'criterios' => $criterios,
            'ordemClasse' => $ordemClasse,
            'escola' => $escola = Configuracao::first(),
            'logoBase64' => \App\Services\DocumentoOficial::logotipo($escola),
            'estatistica' => $this->estatistica($registos),
            'brasaoBase64' => \App\Services\DocumentoOficial::insignia(),
            'emitidoEm' => now('Africa/Luanda'),
        ])->setPaper('a3', 'landscape');

        $response = $pdf->stream('pauta-final-' . $turma->id . '.pdf');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        return $response;
    }

    /** Quadro do fim da pauta. As percentagens de aprovados e reprovados são sobre os já avaliados. */
    private function estatistica($registos): array
    {
        $contar = fn (?array $resultados) => $registos->filter(
            fn ($r) => $resultados === null || in_array($r['resultado_anual']['resultado'] ?? 'pendente', $resultados, true)
        );
        $grupos = [
            'Matriculados' => $contar(null),
            'Avaliados' => $contar(['transita', 'conclui', 'repete']),
            'Aprovados' => $contar(['transita', 'conclui']),
            'Reprovados' => $contar(['repete']),
        ];
        $matriculados = $grupos['Matriculados']->count();
        $avaliados = $grupos['Avaliados']->count();
        $grupos['Por decidir'] = $registos->diffKeys($grupos['Avaliados']);

        return collect($grupos)->map(function ($alunos, $rotulo) use ($matriculados, $avaliados) {
            $total = in_array($rotulo, ['Aprovados', 'Reprovados'], true) ? $avaliados : $matriculados;

            return [
                'M' => $alunos->filter(fn ($r) => $r['aluno']?->sexo === 'M')->count(),
                'F' => $alunos->filter(fn ($r) => $r['aluno']?->sexo === 'F')->count(),
                'MF' => $alunos->count(),
                'percentagem' => $total ? $alunos->count() * 100 / $total : null,
            ];
        })->all();
    }

    public function resultadoAnual(
        Request $request,
        CalculadoraNotas $calculadora,
        CalculadoraResultadoAnual $calculadoraResultado
    ) {
        $request->validate(['turma_id' => ['nullable', 'integer', 'exists:turmas,id']]);

        $turmas = Turma::with(['classe.nivelEnsino', 'anoLectivo'])->orderBy('nome')->get();
        $turmaSelecionada = $request->filled('turma_id')
            ? $turmas->firstWhere('id', $request->integer('turma_id'))
            : null;
        abort_if($request->filled('turma_id') && ! $turmaSelecionada, 404);

        $disciplinas = collect();
        $resultadosAlunos = collect();
        $criterios = null;
        $pautasFechadas = false;
        $precisaConfirmarResultados = false;

        if ($turmaSelecionada) {
            $disciplinas = $this->disciplinasDaTurma($turmaSelecionada)->get();
            $criterios = $calculadora->criterios(
                $turmaSelecionada->classe?->nivelEnsino?->nome,
                $turmaSelecionada->classe?->ordem === null ? null : (int) $turmaSelecionada->classe->ordem
            );
            $ordemClasse = (int) ($turmaSelecionada->classe?->ordem ?? 0);
            $matriculas = Matricula::with('aluno')
                ->where('turma_id', $turmaSelecionada->id)
                ->where('ano_lectivo_id', $turmaSelecionada->ano_lectivo_id)
                ->where('estado', 'ativa')->porNomeDoAluno()->get();
            $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
                ->whereIn('disciplina_id', $disciplinas->pluck('id'))
                ->whereIn('periodo', array_keys(self::PERIODOS))
                ->get()->keyBy(fn (Nota $n) => "{$n->matricula_id}:{$n->disciplina_id}:{$n->periodo}");

            $calculados = $calculadoraResultado->paraMatriculas($matriculas, $calculadora);
            $decisoesConfirmadas = ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
                ->where('confirmado', true)->get()->keyBy('matricula_id');
            $fechamentos = PautaFechamento::where('turma_id', $turmaSelecionada->id)
                ->where('bloqueado', true)
                ->whereIn('disciplina_id', $disciplinas->pluck('id'))
                ->whereIn('periodo', array_keys(self::PERIODOS))->count();
            $pautasFechadas = $disciplinas->isNotEmpty()
                && $fechamentos === $disciplinas->count() * count(self::PERIODOS);

            $resultadosAlunos = $matriculas->map(function (Matricula $matricula) use (
                $disciplinas, $notas, $criterios, $calculados, $ordemClasse, $decisoesConfirmadas
            ) {
                $detalhes = [];
                $resultadoAnual = $calculados->get($matricula->id);
                $aprovadas = 0;
                $abaixoDoCriterio = 0;
                $pendentes = 0;
                $completas = 0;

                foreach ($disciplinas as $disciplina) {
                    $notasTrimestrais = collect(array_keys(self::PERIODOS))->map(
                        fn ($p) => $notas->get("{$matricula->id}:{$disciplina->id}:{$p}")
                    )->values();

                    $valoresTrimestrais = $notasTrimestrais->map(fn ($nota) => $criterios['qualitativo']
                        ? CalculadoraNotas::nomeClassificacao($nota?->classificacao_qualitativa)
                        : $nota?->media_final
                    )->all();

                    $mt3   = $notasTrimestrais->get(2)?->media_final;
                    $exame = $notasTrimestrais->get(2)?->exame;

                    // ---- MFD / MFED ----
                    $mfd = $resultadoAnual['finais'][$disciplina->id]['media'] ?? null;

                    if ($criterios['qualitativo']) {
                        $completo = $notasTrimestrais->every(fn ($n) => filled($n?->classificacao_qualitativa));
                        $temInsuficiente = $notasTrimestrais->contains(
                            fn ($n) => $n?->classificacao_qualitativa === 'insuficiente'
                        );
                        $situacao = ! $completo
                            ? 'Faltam classificações'
                            : ($temInsuficiente
                                ? 'Tem classificação Insuficiente'
                                : 'Sem classificação Insuficiente');
                        $classificacoes = $notasTrimestrais->map(
                            fn ($n) => $n?->classificacao_qualitativa
                                ? CalculadoraNotas::nomeClassificacao($n->classificacao_qualitativa)
                                : '—'
                        )->all();
                        $completas += $completo ? 1 : 0;
                        $pendentes += $completo ? 0 : 1;
                        if ($completo) {
                            if ($temInsuficiente) $abaixoDoCriterio++; else $aprovadas++;
                        }
                        $mediaReferencia = null;
                    } else {
                        $situacao = $mfd === null
                            ? 'Pendente'
                            : ((float) $mfd >= $criterios['aprovacao']
                                ? 'Média de referência dentro do mínimo'
                                : 'Média de referência abaixo do mínimo');
                        $classificacoes = [];
                        if ($situacao === 'Média de referência dentro do mínimo') $aprovadas++;
                        elseif ($situacao === 'Média de referência abaixo do mínimo') $abaixoDoCriterio++;
                        else $pendentes++;
                        $mediaReferencia = $mfd;
                    }

                    $detalhes[] = [
                        'disciplina'          => $disciplina->nome,
                        'valores_trimestrais' => $valoresTrimestrais,
                        'media_referencia'    => $mediaReferencia,
                        'classificacoes'      => $classificacoes,
                        'situacao'            => $situacao,
                        'mt3'                 => $mt3,
                        'tem_exame'           => CalculadoraResultadoAnual::temExame($ordemClasse, $disciplina->tem_exame),
                        'exame'               => $exame,
                        'mfd'                 => $mfd,
                    ];
                }

                $emRecurso = $resultadoAnual['recurso'] ?? [];
                $decisaoConfirmada = $decisoesConfirmadas->get($matricula->id);
                if ($decisaoConfirmada) {
                    $resultadoAnual = [
                        'resultado'         => $decisaoConfirmada->resultado,
                        'motivo'            => $decisaoConfirmada->observacao,
                        'classe_destino_id' => $decisaoConfirmada->classe_seguinte_id,
                        'classe_destino'    => $decisaoConfirmada->classeSeguinte?->nome,
                        'confirmado'        => true,
                    ];
                } else {
                    $resultadoAnual['confirmado'] = false;
                }

                return [
                    'matricula'          => $matricula,
                    'detalhes'           => $detalhes,
                    'aprovadas'          => $aprovadas,
                    'abaixo_do_criterio' => $abaixoDoCriterio,
                    'pendentes'          => $pendentes,
                    'completas'          => $completas,
                    'resultado'          => $resultadoAnual,
                    'recursos'           => $disciplinas->whereIn('id', $emRecurso)->map(fn ($d) => [
                        'id' => $d->id,
                        'nome' => $d->nome,
                        'nota' => $notas->get("{$matricula->id}:{$d->id}:3_trimestre")?->recurso,
                    ])->values(),
                ];
            });
            $precisaConfirmarResultados = $resultadosAlunos->contains(
                fn (array $aluno) => ! ($aluno['resultado']['confirmado'] ?? false)
            );
        }

        return view('pautas.resultado-anual', compact(
            'turmas',
            'turmaSelecionada',
            'disciplinas',
            'resultadosAlunos',
            'criterios',
            'pautasFechadas',
            'precisaConfirmarResultados'
        ));
    }

    public function confirmarResultadosAnuais(
        Request $request,
        CalculadoraNotas $calculadoraNotas,
        CalculadoraResultadoAnual $calculadoraResultado
    ) {
        $dados = $request->validate(['turma_id' => ['required', 'integer', 'exists:turmas,id']]);
        $turma = Turma::with(['classe.nivelEnsino', 'curso', 'anoLectivo'])->findOrFail($dados['turma_id']);
        $disciplinas = $this->disciplinasDaTurma($turma)->get();

        if ($disciplinas->isEmpty()) {
            return back()->withErrors(['turma_id' => 'A turma não tem disciplinas curriculares configuradas.']);
        }

        $fechamentos = PautaFechamento::where('turma_id', $turma->id)
            ->where('bloqueado', true)
            ->whereIn('disciplina_id', $disciplinas->pluck('id'))
            ->whereIn('periodo', array_keys(self::PERIODOS))->count();
        $fechamentosEsperados = $disciplinas->count() * count(self::PERIODOS);

        if ($fechamentos !== $fechamentosEsperados) {
            return back()->withErrors([
                'turma_id' => 'Antes da confirmação anual, a Direcção deve fechar as pautas dos três trimestres de todas as disciplinas da turma.',
            ]);
        }

        $matriculas = Matricula::where('turma_id', $turma->id)
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')->porNomeDoAluno()->get();
        $resultados = $calculadoraResultado->paraMatriculas($matriculas, $calculadoraNotas);
        $confirmados = 0;
        $pendentes = 0;

        DB::transaction(function () use ($matriculas, $resultados, $request, &$confirmados, &$pendentes) {
            ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
                ->where('confirmado', true)
                ->update(['confirmado' => false, 'decidido_por' => null, 'decidido_em' => null, 'updated_at' => now()]);

            foreach ($matriculas as $matricula) {
                $r = $resultados->get($matricula->id);
                if (! $r || $r['resultado'] === 'pendente') { $pendentes++; continue; }
                ResultadoAnual::updateOrCreate(
                    ['matricula_id' => $matricula->id],
                    [
                        'resultado'          => $r['resultado'],
                        'classe_seguinte_id' => $r['classe_destino_id'],
                        'observacao'         => Str::limit($r['motivo'], 490),
                        'confirmado'         => true,
                        'decidido_por'       => $request->user()->id,
                        'decidido_em'        => now(),
                    ]
                );
                $confirmados++;
            }
        });

        return redirect()
            ->route('pautas.resultado-anual', ['turma_id' => $turma->id])
            ->with('sucesso', "{$confirmados} resultado(s) confirmado(s) em lote. {$pendentes} caso(s) continuam pendentes de revisão.");
    }

    /**
     * Regista as notas do Exame de Recurso. É feito depois de as pautas estarem fechadas,
     * por isso só a Direcção o pode fazer e só nas disciplinas em que o aluno foi admitido.
     */
    public function guardarRecurso(
        Request $request,
        CalculadoraNotas $calculadoraNotas,
        CalculadoraResultadoAnual $calculadoraResultado
    ) {
        $dados = $request->validate([
            'matricula_id' => ['required', 'integer', 'exists:matriculas,id'],
            'recurso' => ['required', 'array', 'min:1'],
        ]);
        $matricula = Matricula::with('turma.classe.nivelEnsino')
            ->where('estado', 'ativa')->findOrFail($dados['matricula_id']);
        $criterios = $calculadoraNotas->criterios(
            $matricula->turma->classe?->nivelEnsino?->nome,
            (int) $matricula->turma->classe?->ordem
        );
        $request->validate(
            ['recurso.*' => ['nullable', 'numeric', "between:{$criterios['minimo']},{$criterios['maximo']}"]],
            [],
            ['recurso.*' => 'nota de recurso']
        );

        $admitidas = $calculadoraResultado->paraMatricula($matricula, $calculadoraNotas)['recurso'] ?? [];
        abort_if(
            array_diff(array_keys($dados['recurso']), $admitidas) !== [],
            422,
            'O aluno não está admitido a Exame de Recurso numa das disciplinas indicadas.'
        );

        DB::transaction(function () use ($dados, $matricula, $request) {
            foreach ($dados['recurso'] as $disciplinaId => $valor) {
                $nota = Nota::where('matricula_id', $matricula->id)
                    ->where('disciplina_id', $disciplinaId)
                    ->where('periodo', '3_trimestre')
                    ->firstOrFail();
                $nota->recurso = $valor;
                if ($nota->isDirty('recurso')) {
                    $nota->alterado_por = $request->user()->id;
                    $nota->save();
                    ResultadoAnual::anularConfirmacao($matricula->id);
                }
            }
        });

        return redirect()
            ->route('pautas.resultado-anual', ['turma_id' => $matricula->turma_id])
            ->with('sucesso', 'Notas de recurso guardadas.');
    }

    private function disciplinasDaTurma(Turma $turma)
    {
        $q = Disciplina::where('classe_id', $turma->classe_id);
        if ($turma->curso_id) {
            $q->where(fn ($x) => $x->whereNull('curso_id')->orWhere('curso_id', $turma->curso_id));
        } else {
            $q->whereNull('curso_id');
        }
        return $q->orderBy('nome');
    }
}