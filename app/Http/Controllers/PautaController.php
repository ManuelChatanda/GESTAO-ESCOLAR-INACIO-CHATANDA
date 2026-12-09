<?php

namespace App\Http\Controllers;

use App\Models\Classe;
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
            ->where('estado', 'ativa')->orderBy('id')->get();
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
        $classeSeguinte = Classe::where('ordem', $ordemClasse + 1)->first(['id', 'nome']);
        $decisoesConfirmadas = ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
            ->where('confirmado', true)->get()->keyBy('matricula_id');
        $calculadora = app(CalculadoraNotas::class);

        $isExame   = in_array($ordemClasse, CalculadoraResultadoAnual::CLASSES_EXAME, true);
        $pesoExame = $isExame ? ($ordemClasse === 12 ? 0.5 : 0.4) : 0.0;
        $pesoMT3   = 1 - $pesoExame;

        $registos = $matriculas->map(function (Matricula $matricula) use (
            $disciplinas, $notas, $criterios, $calculadora, $calculadoraResultado,
            $ordemClasse, $classeSeguinte, $turma, $decisoesConfirmadas, $isExame, $pesoExame, $pesoMT3
        ) {
            $resultados = [];
            $disciplinasParaResultado = [];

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

                // MFD / MFED — usa media_final normal de cada trimestre
                $mt1 = $trimestres['1_trimestre']['media'] ?? null;
                $mt2 = $trimestres['2_trimestre']['media'] ?? null;
                $mt3 = $trimestres['3_trimestre']['media'] ?? null;
                $exame = $trimestres['3_trimestre']['exame'] ?? null;

                if ($isExame) {
                    $mfd = ($mt3 !== null && $exame !== null)
                        ? round($pesoMT3 * (float) $mt3 + $pesoExame * (float) $exame)
                        : null;
                } else {
                    $medias = collect([$mt1, $mt2, $mt3])->filter(fn ($v) => $v !== null && $v !== '');
                    $mfd = $medias->count() === 3 ? round($medias->avg()) : null;
                }

                $resultados[$disciplina->id] = [
                    'trimestres'          => $trimestres,
                    'media_anual'         => $mfd,
                    'mfd'                 => $mfd,
                    'classificacao_anual' => $mfd !== null
                        ? $calculadora->classificacao((float) $mfd, $criterios['primario'])
                        : null,
                ];
                $disciplinasParaResultado[] = [
                    'nome' => $disciplina->nome,
                    'trimestres' => array_values(array_map(
                        fn ($t) => [
                            'media'         => $t['media'],
                            'classificacao' => $t['classificacao'],
                            'exame'         => $t['exame'],
                        ],
                        $trimestres
                    )),
                ];
            }

            $resultadoAnual = $calculadoraResultado->calcular(
                $disciplinasParaResultado,
                $criterios['qualitativo'],
                $ordemClasse,
                $criterios['aprovacao']
            );
            $resultadoAnual = $calculadoraResultado->completarResultado(
                $resultadoAnual,
                $ordemClasse,
                $turma->classe_id,
                $turma->classe?->nome,
                $classeSeguinte
            );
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

        $brasaoPath = resource_path('img/REPU.jpg');
        $brasaoBase64 = file_exists($brasaoPath)
            ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($brasaoPath))
            : null;

        $pdf = Pdf::loadView('pautas.pdf', [
            'turma' => $turma,
            'disciplinas' => $disciplinas,
            'registos' => $registos,
            'periodos' => self::PERIODOS,
            'criterios' => $criterios,
            'isExame' => $isExame,
            'escola' => Configuracao::first(),
            'brasaoBase64' => $brasaoBase64,
            'emitidoEm' => now(),
        ])->setPaper('a3', 'landscape');

        $response = $pdf->stream('pauta-final-' . $turma->id . '.pdf');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        return $response;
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
                ->where('estado', 'ativa')->orderBy('id')->get();
            $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
                ->whereIn('disciplina_id', $disciplinas->pluck('id'))
                ->whereIn('periodo', array_keys(self::PERIODOS))
                ->get()->keyBy(fn (Nota $n) => "{$n->matricula_id}:{$n->disciplina_id}:{$n->periodo}");

            $classeSeguinte = Classe::where('ordem', $ordemClasse + 1)->first(['id', 'nome']);
            $decisoesConfirmadas = ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
                ->where('confirmado', true)->get()->keyBy('matricula_id');
            $fechamentos = PautaFechamento::where('turma_id', $turmaSelecionada->id)
                ->where('bloqueado', true)
                ->whereIn('disciplina_id', $disciplinas->pluck('id'))
                ->whereIn('periodo', array_keys(self::PERIODOS))->count();
            $pautasFechadas = $disciplinas->isNotEmpty()
                && $fechamentos === $disciplinas->count() * count(self::PERIODOS);
            $classeAtualId = $turmaSelecionada->classe_id;
            $classeAtualNome = $turmaSelecionada->classe?->nome;

            $isExame   = in_array($ordemClasse, CalculadoraResultadoAnual::CLASSES_EXAME, true);
            $pesoExame = $isExame ? ($ordemClasse === 12 ? 0.5 : 0.4) : 0.0;
            $pesoMT3   = 1 - $pesoExame;

            $resultadosAlunos = $matriculas->map(function (Matricula $matricula) use (
                $disciplinas, $notas, $criterios, $calculadora, $calculadoraResultado,
                $ordemClasse, $classeSeguinte, $classeAtualId, $classeAtualNome,
                $decisoesConfirmadas, $isExame, $pesoExame, $pesoMT3
            ) {
                $detalhes = [];
                $disciplinasParaResultado = [];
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

                    $mt1   = $notasTrimestrais->get(0)?->media_final;
                    $mt2   = $notasTrimestrais->get(1)?->media_final;
                    $mt3   = $notasTrimestrais->get(2)?->media_final;
                    $exame = $notasTrimestrais->get(2)?->exame;

                    // ---- MFD / MFED ----
                    $mfd = null;
                    if ($isExame) {
                        if ($mt3 !== null && $exame !== null) {
                            $mfd = round($pesoMT3 * (float) $mt3 + $pesoExame * (float) $exame);
                        }
                    } else {
                        $comp = collect([$mt1, $mt2, $mt3])->filter(fn ($v) => $v !== null && $v !== '');
                        $mfd = $comp->count() === 3 ? round($comp->avg()) : null;
                    }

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
                        'exame'               => $exame,
                        'mfd'                 => $mfd,
                    ];

                    $disciplinasParaResultado[] = [
                        'nome' => $disciplina->nome,
                        'trimestres' => $notasTrimestrais->map(fn ($n) => [
                            'media'         => $n?->media_final,
                            'classificacao' => $n?->classificacao_qualitativa,
                            'exame'         => $n?->exame,
                        ])->all(),
                    ];
                }

                $resultadoAnual = $calculadoraResultado->calcular(
                    $disciplinasParaResultado,
                    $criterios['qualitativo'],
                    $ordemClasse,
                    $criterios['aprovacao']
                );
                $resultadoAnual = $calculadoraResultado->completarResultado(
                    $resultadoAnual,
                    $ordemClasse,
                    $classeAtualId,
                    $classeAtualNome,
                    $classeSeguinte
                );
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
            'classeTransicao',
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
            ->where('estado', 'ativa')->orderBy('id')->get();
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
                        'observacao'         => $r['motivo'],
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