<?php

namespace App\Http\Controllers;

use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\Turma;
use App\Models\Classe;
use App\Models\Configuracao;
use App\Models\PautaFechamento;
use App\Models\ResultadoAnual;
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
        $request->validate([
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
        ]);

        $turmas = Turma::with(['classe', 'anoLectivo'])->orderBy('nome')->get();
        $turmaSelecionada = $request->filled('turma_id')
            ? $turmas->firstWhere('id', $request->integer('turma_id'))
            : null;

        abort_if($request->filled('turma_id') && ! $turmaSelecionada, 404);

        $quantidadeAlunos = $turmaSelecionada
            ? Matricula::where('turma_id', $turmaSelecionada->id)
                ->where('ano_lectivo_id', $turmaSelecionada->ano_lectivo_id)
                ->where('estado', 'ativa')
                ->count()
            : 0;
        $quantidadeDisciplinas = $turmaSelecionada
            ? $this->disciplinasDaTurma($turmaSelecionada)->count()
            : 0;

        return view('pautas.index', compact(
            'turmas',
            'turmaSelecionada',
            'quantidadeAlunos',
            'quantidadeDisciplinas'
        ));
    }

    public function pdf(Request $request, CalculadoraResultadoAnual $calculadoraResultado)
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
        ]);

        $turma = Turma::with(['classe.nivelEnsino', 'curso', 'anoLectivo'])
            ->findOrFail($dados['turma_id']);
        $matriculas = Matricula::with('aluno')
            ->where('turma_id', $turma->id)
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')
            ->orderBy('id')
            ->get();
        $disciplinas = $this->disciplinasDaTurma($turma)->get();
        $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
            ->whereIn('disciplina_id', $disciplinas->pluck('id'))
            ->whereIn('periodo', array_keys(self::PERIODOS))
            ->get()
            ->keyBy(fn (Nota $nota) => "{$nota->matricula_id}:{$nota->disciplina_id}:{$nota->periodo}");
        $criterios = app(CalculadoraNotas::class)->criterios(
            $turma->classe?->nivelEnsino?->nome,
            $turma->classe?->ordem === null ? null : (int) $turma->classe->ordem
        );
        $ordemClasse = (int) ($turma->classe?->ordem ?? 0);
        $classeSeguinte = Classe::where('ordem', $ordemClasse + 1)->first(['id', 'nome']);
        $classeAtualId = $turma->classe_id;
        $classeAtualNome = $turma->classe?->nome;
        $decisoesConfirmadas = ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
            ->where('confirmado', true)
            ->get()
            ->keyBy('matricula_id');
        $calculadora = app(CalculadoraNotas::class);

        $registos = $matriculas->map(function (Matricula $matricula) use (
            $disciplinas,
            $notas,
            $criterios,
            $calculadora,
            $calculadoraResultado,
            $ordemClasse,
            $classeSeguinte,
            $classeAtualId,
            $classeAtualNome,
            $decisoesConfirmadas
        ) {
            $resultados = [];
            $disciplinasParaResultado = [];

            foreach ($disciplinas as $disciplina) {
                $trimestres = [];

                foreach (self::PERIODOS as $periodo => $rotulo) {
                    $nota = $notas->get("{$matricula->id}:{$disciplina->id}:{$periodo}");
                    $trimestres[$periodo] = [
                        'rotulo' => $rotulo,
                        'media' => $nota?->media_final,
                        'exame' => $nota?->exame,
                        'classificacao' => $nota?->classificacao_qualitativa,
                        'apreciacao' => $nota?->apreciacao_descritiva,
                    ];
                }

                $medias = collect($trimestres)->pluck('media');
                $mediaAnual = $medias->every(fn ($media) => $media !== null)
                    ? round($medias->map(fn ($media) => (float) $media)->avg())
                    : null;

                $resultados[$disciplina->id] = [
                    'trimestres' => $trimestres,
                    'media_anual' => $mediaAnual,
                    'classificacao_anual' => $mediaAnual !== null
                        ? $calculadora->classificacao((float) $mediaAnual, $criterios['primario'])
                        : null,
                ];
                $disciplinasParaResultado[] = [
                    'nome' => $disciplina->nome,
                    'trimestres' => array_map(
                        fn ($trimestre) => [
                            'media' => $trimestre['media'],
                            'classificacao' => $trimestre['classificacao'],
                        ],
                        array_values($trimestres)
                    ),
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
                    'resultado' => $decisaoConfirmada->resultado,
                    'motivo' => $decisaoConfirmada->observacao,
                    'classe_destino_id' => $decisaoConfirmada->classe_seguinte_id,
                    'classe_destino' => $decisaoConfirmada->classeSeguinte?->nome,
                    'confirmado' => true,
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
    )
    {
        $request->validate([
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
        ]);

        $turmas = Turma::with(['classe.nivelEnsino', 'anoLectivo'])->orderBy('nome')->get();
        $turmaSelecionada = $request->filled('turma_id')
            ? $turmas->firstWhere('id', $request->integer('turma_id'))
            : null;
        abort_if($request->filled('turma_id') && ! $turmaSelecionada, 404);

        $disciplinas = collect();
        $resultadosAlunos = collect();
        $criterios = null;
        $pautasFechadas = false;

        if ($turmaSelecionada) {
            $disciplinas = $this->disciplinasDaTurma($turmaSelecionada)->get();
            $criterios = $calculadora->criterios(
                $turmaSelecionada->classe?->nivelEnsino?->nome,
                $turmaSelecionada->classe?->ordem === null ? null : (int) $turmaSelecionada->classe->ordem
            );
            $matriculas = Matricula::with('aluno')
                ->where('turma_id', $turmaSelecionada->id)
                ->where('ano_lectivo_id', $turmaSelecionada->ano_lectivo_id)
                ->where('estado', 'ativa')
                ->orderBy('id')
                ->get();
            $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
                ->whereIn('disciplina_id', $disciplinas->pluck('id'))
                ->whereIn('periodo', array_keys(self::PERIODOS))
                ->get()
                ->keyBy(fn (Nota $nota) => "{$nota->matricula_id}:{$nota->disciplina_id}:{$nota->periodo}");

            $ordemClasse = (int) ($turmaSelecionada->classe?->ordem ?? 0);
            $classeSeguinte = Classe::where('ordem', $ordemClasse + 1)->first(['id', 'nome']);
            $decisoesConfirmadas = ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
                ->where('confirmado', true)
                ->get()
                ->keyBy('matricula_id');
            $fechamentos = PautaFechamento::where('turma_id', $turmaSelecionada->id)
                ->where('bloqueado', true)
                ->whereIn('disciplina_id', $disciplinas->pluck('id'))
                ->whereIn('periodo', array_keys(self::PERIODOS))
                ->count();
            $pautasFechadas = $disciplinas->isNotEmpty()
                && $fechamentos === $disciplinas->count() * count(self::PERIODOS);
            $classeAtualId = $turmaSelecionada->classe_id;
            $classeAtualNome = $turmaSelecionada->classe?->nome;
            $resultadosAlunos = $matriculas->map(function (Matricula $matricula) use (
                $disciplinas,
                $notas,
                $criterios,
                $calculadora,
                $calculadoraResultado,
                $ordemClasse,
                $classeSeguinte,
                $classeAtualId,
                $classeAtualNome,
                $decisoesConfirmadas
            ) {
                $detalhes = [];
                $disciplinasParaResultado = [];
                $aprovadas = 0;
                $abaixoDoCriterio = 0;
                $pendentes = 0;
                $completas = 0;

                foreach ($disciplinas as $disciplina) {
                    $notasTrimestrais = collect(array_keys(self::PERIODOS))->map(
                        fn ($periodo) => $notas->get("{$matricula->id}:{$disciplina->id}:{$periodo}")
                    );
                    $valoresTrimestrais = $notasTrimestrais->map(fn ($nota) => $criterios['qualitativo']
                        ? CalculadoraNotas::nomeClassificacao($nota?->classificacao_qualitativa)
                        : $nota?->media_final
                    )->all();

                    if ($criterios['qualitativo']) {
                        $completo = $notasTrimestrais->every(fn ($nota) => filled($nota?->classificacao_qualitativa));
                        $temInsuficiente = $notasTrimestrais->contains(
                            fn ($nota) => $nota?->classificacao_qualitativa === 'insuficiente'
                        );
                        $situacao = ! $completo
                            ? 'Faltam classificações'
                            : ($temInsuficiente
                                ? 'Tem classificação Insuficiente'
                                : 'Sem classificação Insuficiente');
                        $mediaReferencia = null;
                        $classificacoes = $notasTrimestrais->map(
                            fn ($nota) => $nota?->classificacao_qualitativa
                                ? CalculadoraNotas::nomeClassificacao($nota->classificacao_qualitativa)
                                : '—'
                        )->all();
                        $completas += $completo ? 1 : 0;
                        $pendentes += $completo ? 0 : 1;
                        if ($completo) {
                            if ($temInsuficiente) {
                                $abaixoDoCriterio++;
                            } else {
                                $aprovadas++;
                            }
                        }
                    } else {
                        $medias = $notasTrimestrais->pluck('media_final');
                        $mediaReferencia = $medias->count() === count(self::PERIODOS)
                            && $medias->every(fn ($media) => $media !== null)
                                ? round($medias->map(fn ($media) => (float) $media)->avg())
                                : null;
                        $situacao = $mediaReferencia === null
                            ? 'Pendente'
                            : ((float) $mediaReferencia >= $criterios['aprovacao']
                                ? 'Média de referência dentro do mínimo'
                                : 'Média de referência abaixo do mínimo');
                        $classificacoes = [];
                        if ($situacao === 'Média de referência dentro do mínimo') {
                            $aprovadas++;
                        } elseif ($situacao === 'Média de referência abaixo do mínimo') {
                            $abaixoDoCriterio++;
                        } else {
                            $pendentes++;
                        }
                    }

                    $detalhes[] = [
                        'disciplina' => $disciplina->nome,
                        'valores_trimestrais' => $valoresTrimestrais,
                        'media_referencia' => $mediaReferencia,
                        'classificacoes' => $classificacoes,
                        'situacao' => $situacao,
                    ];

                    $disciplinasParaResultado[] = [
                        'nome' => $disciplina->nome,
                        'trimestres' => $notasTrimestrais->map(fn ($nota) => [
                            'media' => $nota?->media_final,
                            'classificacao' => $nota?->classificacao_qualitativa,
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
                        'resultado' => $decisaoConfirmada->resultado,
                        'motivo' => $decisaoConfirmada->observacao,
                        'classe_destino_id' => $decisaoConfirmada->classe_seguinte_id,
                        'classe_destino' => $decisaoConfirmada->classeSeguinte?->nome,
                        'confirmado' => true,
                    ];
                } else {
                    $resultadoAnual['confirmado'] = false;
                }

                return [
                    'matricula' => $matricula,
                    'detalhes' => $detalhes,
                    'aprovadas' => $aprovadas,
                    'abaixo_do_criterio' => $abaixoDoCriterio,
                    'pendentes' => $pendentes,
                    'completas' => $completas,
                    'resultado' => $resultadoAnual,
                ];
            });
        }

        return view('pautas.resultado-anual', compact(
            'turmas',
            'turmaSelecionada',
            'disciplinas',
            'resultadosAlunos',
            'criterios',
            'pautasFechadas'
        ));
    }

    public function confirmarResultadosAnuais(
        Request $request,
        CalculadoraNotas $calculadoraNotas,
        CalculadoraResultadoAnual $calculadoraResultado
    ) {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
        ]);
        $turma = Turma::with(['classe.nivelEnsino', 'curso', 'anoLectivo'])->findOrFail($dados['turma_id']);
        $disciplinas = $this->disciplinasDaTurma($turma)->get();

        if ($disciplinas->isEmpty()) {
            return back()->withErrors(['turma_id' => 'A turma não tem disciplinas curriculares configuradas.']);
        }

        $fechamentos = PautaFechamento::where('turma_id', $turma->id)
            ->where('bloqueado', true)
            ->whereIn('disciplina_id', $disciplinas->pluck('id'))
            ->whereIn('periodo', array_keys(self::PERIODOS))
            ->count();
        $fechamentosEsperados = $disciplinas->count() * count(self::PERIODOS);

        if ($fechamentos !== $fechamentosEsperados) {
            return back()->withErrors([
                'turma_id' => 'Antes da confirmação anual, a Direcção deve fechar as pautas dos três trimestres de todas as disciplinas da turma.',
            ]);
        }

        $matriculas = Matricula::where('turma_id', $turma->id)
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')
            ->orderBy('id')
            ->get();
        $resultados = $calculadoraResultado->paraMatriculas($matriculas, $calculadoraNotas);
        $confirmados = 0;
        $pendentes = 0;

        DB::transaction(function () use ($matriculas, $resultados, $request, &$confirmados, &$pendentes) {
            ResultadoAnual::whereIn('matricula_id', $matriculas->pluck('id'))
                ->where('confirmado', true)
                ->update([
                    'confirmado' => false,
                    'decidido_por' => null,
                    'decidido_em' => null,
                    'updated_at' => now(),
                ]);

            foreach ($matriculas as $matricula) {
                $resultado = $resultados->get($matricula->id);
                if (! $resultado || $resultado['resultado'] === 'pendente') {
                    $pendentes++;
                    continue;
                }

                ResultadoAnual::updateOrCreate(
                    ['matricula_id' => $matricula->id],
                    [
                        'resultado' => $resultado['resultado'],
                        'classe_seguinte_id' => $resultado['classe_destino_id'],
                        'observacao' => $resultado['motivo'],
                        'confirmado' => true,
                        'decidido_por' => $request->user()->id,
                        'decidido_em' => now(),
                    ]
                );
                $confirmados++;
            }
        });

        return redirect()
            ->route('pautas.resultado-anual', ['turma_id' => $turma->id])
            ->with(
                'sucesso',
                "{$confirmados} resultado(s) confirmado(s) em lote. {$pendentes} caso(s) continuam pendentes de revisão."
            );
    }

    private function disciplinasDaTurma(Turma $turma)
    {
        $query = Disciplina::where('classe_id', $turma->classe_id);

        if ($turma->curso_id) {
            $query->where(function ($disciplinas) use ($turma) {
                $disciplinas->whereNull('curso_id')
                    ->orWhere('curso_id', $turma->curso_id);
            });
        } else {
            $query->whereNull('curso_id');
        }

        return $query->orderBy('nome');
    }
}
