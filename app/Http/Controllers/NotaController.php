<?php

namespace App\Http\Controllers;

use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\PautaFechamento;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Services\CalculadoraNotas;
use App\Services\CalculadoraResultadoAnual;
use App\Models\Configuracao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotaController extends Controller
{
    private const PERIODOS = ['1_trimestre', '2_trimestre', '3_trimestre'];

    public function index(Request $request, CalculadoraNotas $calculadora)
    {
        $request->validate([
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['nullable', 'integer', 'exists:disciplinas,id'],
            'periodo' => ['nullable', Rule::in(self::PERIODOS)],
        ]);

        $utilizador = $request->user();
        $turmasQuery = Turma::with(['classe.nivelEnsino', 'anoLectivo'])->orderBy('nome');

        if ($utilizador->isProfessor()) {
            $turmasQuery->whereHas('disciplinas', function ($query) use ($utilizador) {
                $query->where('turma_disciplina_professor.user_id', $utilizador->id);
            });
        }

        $turmas = $turmasQuery->get();
        $turmaSelecionada = null;
        $disciplinas = collect();
        $matriculas = collect();
        $notas = collect();
        $criterios = null;
        $pautaBloqueada = false;
        $temExame = false;
        $mediasFinais = collect();

        if ($request->filled('turma_id')) {
            $turmaSelecionada = (clone $turmasQuery)->whereKey($request->integer('turma_id'))->firstOrFail();
            $criterios = $this->criteriosDaTurma($turmaSelecionada, $calculadora);

            if ($utilizador->isProfessor()) {
                $disciplinas = $turmaSelecionada->disciplinas()
                    ->wherePivot('user_id', $utilizador->id)
                    ->orderBy('nome')
                    ->get();
            } else {
                $disciplinas = $this->disciplinasCurriculares($turmaSelecionada)
                    ->orderBy('nome')
                    ->get();
            }

            if ($request->filled('disciplina_id')) {
                abort_unless($disciplinas->contains('id', $request->integer('disciplina_id')), 403);

                if ($request->filled('periodo')) {
                    // ✅ Correção: cast explícito para string (evita Stringable na query)
                    $periodo      = (string) $request->input('periodo');
                    $disciplinaId = $request->integer('disciplina_id');

                    $matriculas = Matricula::with('aluno')
                        ->where('turma_id', $turmaSelecionada->id)
                        ->where('ano_lectivo_id', $turmaSelecionada->ano_lectivo_id)
                        ->where('estado', 'ativa')
                        ->orderBy('id')
                        ->get();

                    $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
                        ->where('disciplina_id', $disciplinaId)
                        ->where('periodo', $periodo)   // ← string nativa
                        ->get()
                        ->keyBy('matricula_id');

                    $ordemClasse = (int) ($turmaSelecionada->classe?->ordem ?? 0);
                    $disciplina = $disciplinas->firstWhere('id', $disciplinaId);
                    $temExame = ! $criterios['qualitativo']
                        && $periodo === '3_trimestre'
                        && CalculadoraResultadoAnual::temExame($ordemClasse, $disciplina->tem_exame);

                    if ($periodo === '3_trimestre' && ! $criterios['qualitativo']) {
                        $mediasFinais = $this->mediasFinais($matriculas, $disciplina, $ordemClasse);
                    }

                    $pautaBloqueada = PautaFechamento::where('turma_id', $turmaSelecionada->id)
                        ->where('disciplina_id', $disciplinaId)
                        ->where('periodo', $periodo)   // ← string nativa
                        ->value('bloqueado') ?? false;
                }
            }
        }

        return view('notas.index', compact(
            'turmas',
            'turmaSelecionada',
            'disciplinas',
            'matriculas',
            'notas',
            'criterios',
            'pautaBloqueada',
            'temExame',
            'mediasFinais'
        ));
    }

    public function store(Request $request, CalculadoraNotas $calculadora)
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['required', 'integer', 'exists:disciplinas,id'],
            'periodo' => ['required', Rule::in(self::PERIODOS)],
            'notas' => ['required', 'array', 'min:1'],
            'notas.*' => ['array'],
        ]);

        $dados['periodo'] = (string) $dados['periodo']; // ✅ garantir string nativa

        $turma = $this->turmaAutorizada($request, $dados['turma_id']);
        $criterios = $this->criteriosDaTurma($turma, $calculadora);
        $camposQualitativos = [
            'mac_qualitativa',
            'prova_professor_qualitativa',
            'prova_trimestral_qualitativa',
            'classificacao_qualitativa',
        ];
        $regrasNotas = [];

        if ($criterios['qualitativo']) {
            foreach ($camposQualitativos as $campo) {
                $regrasNotas["notas.*.{$campo}"] = ['nullable', Rule::in(array_keys(CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS))];
            }
            $regrasNotas['notas.*.apreciacao_descritiva'] = ['nullable', 'string', 'max:2000'];
        } else {
            foreach (['prova_professor', 'prova_trimestral', 'exame'] as $campo) {
                $regrasNotas["notas.*.{$campo}"] = [
                    'nullable',
                    'numeric',
                    "between:{$criterios['minimo']},{$criterios['maximo']}",
                ];
            }
            $regrasNotas['notas.*.mac'] = ['nullable', 'numeric', "between:{$criterios['minimo']},{$criterios['maximo']}"];
            $regrasNotas['notas.*.apreciacao_descritiva'] = ['nullable', 'string', 'max:2000'];
        }
        $request->validate($regrasNotas);
        $dados['notas'] = $request->input('notas');

        $disciplina = $this->disciplinasCurriculares($turma)
            ->whereKey($dados['disciplina_id'])
            ->first();

        if ($request->user()->isProfessor()) {
            abort_unless($disciplina, 403);
            abort_unless(
                $turma->disciplinas()
                    ->whereKey($disciplina->id)
                    ->wherePivot('user_id', $request->user()->id)
                    ->exists(),
                403
            );
        } else {
            abort_unless($disciplina, 403);
        }

        $aceitaExame = ! $criterios['qualitativo']
            && $dados['periodo'] === '3_trimestre'
            && CalculadoraResultadoAnual::temExame((int) ($turma->classe?->ordem ?? 0), $disciplina->tem_exame);

        $pautaBloqueada = PautaFechamento::where('turma_id', $turma->id)
            ->where('disciplina_id', $disciplina->id)
            ->where('periodo', $dados['periodo'])
            ->where('bloqueado', true)
            ->exists();
        abort_if($pautaBloqueada, 422, 'Esta pauta está fechada e não aceita alterações.');

        $matriculas = Matricula::whereIn('id', array_keys($dados['notas']))
            ->where('turma_id', $turma->id)
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')
            ->get()
            ->keyBy('id');

        abort_unless(
            $matriculas->count() === count($dados['notas']),
            422,
            'A lista contém matrículas que não pertencem a esta turma.'
        );

        DB::transaction(function () use ($dados, $turma, $request, $calculadora, $matriculas, $criterios, $aceitaExame) {
            foreach ($dados['notas'] as $matriculaId => $valores) {
                $nota = Nota::firstOrNew([
                    'matricula_id' => $matriculas->get($matriculaId)->id,
                    'disciplina_id' => $dados['disciplina_id'],
                    'periodo' => $dados['periodo'],
                ]);

                $camposQualitativos = [
                    'mac_qualitativa',
                    'prova_professor_qualitativa',
                    'prova_trimestral_qualitativa',
                    'classificacao_qualitativa',
                    'apreciacao_descritiva',
                ];
                $camposNumericos = ['mac', 'prova_professor', 'prova_trimestral', 'exame', 'apreciacao_descritiva'];
                $temNotaLancada = collect($criterios['qualitativo'] ? $camposQualitativos : $camposNumericos)
                    ->contains(fn ($campo) => isset($valores[$campo]) && $valores[$campo] !== '');

                if (! $nota->exists && ! $temNotaLancada) {
                    continue;
                }

                if ($nota->exists && $nota->bloqueado) {
                    abort(422, 'Uma ou mais pautas estão bloqueadas e não podem ser alteradas.');
                }

                if ($criterios['qualitativo'] && $temNotaLancada && empty($valores['classificacao_qualitativa'])) {
                    abort(422, 'Indica a classificação qualitativa do trimestre para cada aluno avaliado.');
                }

                // AJUSTE 2 — preservar MAC quando não vier no POST
                $macFinal = $criterios['qualitativo']
                    ? $nota->mac
                    : (array_key_exists('mac', $valores) && $valores['mac'] !== ''
                        ? $valores['mac']
                        : $nota->mac);

                $media = $criterios['qualitativo']
                    ? null
                    : $calculadora->mediaPeriodo(
                        $macFinal !== null ? (float) $macFinal : null,
                        $this->notaOpcional($valores, 'prova_professor'),
                        $this->notaOpcional($valores, 'prova_trimestral')
                    );
                $classificacao = $criterios['qualitativo']
                    ? ($valores['classificacao_qualitativa'] ?? null)
                    : $calculadora->classificacao($media, $criterios['primario']);

                $nota->fill([
                    'ano_lectivo_id' => $turma->ano_lectivo_id,
                    'mac' => $macFinal,
                    'prova_professor' => $criterios['qualitativo'] ? $nota->prova_professor : ($valores['prova_professor'] ?? null),
                    'prova_trimestral' => $criterios['qualitativo'] ? $nota->prova_trimestral : ($valores['prova_trimestral'] ?? null),
                    'exame' => $aceitaExame && array_key_exists('exame', $valores) ? $valores['exame'] : $nota->exame,
                    'media_final' => $criterios['qualitativo'] ? $nota->media_final : $media,
                    'situacao' => $criterios['qualitativo']
                        ? $nota->situacao
                        : $calculadora->situacao($media, $criterios['aprovacao']),
                    'mac_qualitativa' => $criterios['qualitativo'] ? ($valores['mac_qualitativa'] ?? null) : null,
                    'prova_professor_qualitativa' => $criterios['qualitativo'] ? ($valores['prova_professor_qualitativa'] ?? null) : null,
                    'prova_trimestral_qualitativa' => $criterios['qualitativo'] ? ($valores['prova_trimestral_qualitativa'] ?? null) : null,
                    'classificacao_qualitativa' => $classificacao,
                    'apreciacao_descritiva' => $valores['apreciacao_descritiva'] ?? null,
                ]);

                if ($nota->exists) {
                    $nota->alterado_por = $request->user()->id;
                } else {
                    $nota->lancado_por = $request->user()->id;
                }

                $nota->save();
                if ($nota->wasChanged()) {
                    ResultadoAnual::anularConfirmacao($nota->matricula_id);
                }
            }
        });

        return redirect()
            ->route('notas.index', [
                'turma_id' => $turma->id,
                'disciplina_id' => $dados['disciplina_id'],
                'periodo' => $dados['periodo'],
            ])
            ->with('sucesso', 'Notas guardadas com sucesso.');
    }

    public function toggleBloqueio(Request $request, Nota $nota)
    {
        abort_unless($request->user()->isDirecao(), 403);
        $this->turmaAutorizada($request, $nota->matricula->turma_id);

        $nota->update(['bloqueado' => ! $nota->bloqueado]);

        return back()->with(
            'sucesso',
            $nota->bloqueado ? 'Pauta bloqueada para alterações.' : 'Pauta desbloqueada.'
        );
    }

    public function toggleFechamento(Request $request)
    {
        abort_unless($request->user()->isDirecao(), 403);

        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['required', 'integer', 'exists:disciplinas,id'],
            'periodo' => ['required', Rule::in(self::PERIODOS)],
            'bloqueado' => ['required', 'boolean'],
        ]);
        $dados['periodo'] = (string) $dados['periodo']; // ✅

        $turma = $this->turmaAutorizada($request, $dados['turma_id']);
        $disciplina = $this->disciplinasCurriculares($turma)
            ->whereKey($dados['disciplina_id'])
            ->firstOrFail();

        PautaFechamento::updateOrCreate(
            [
                'turma_id' => $turma->id,
                'disciplina_id' => $disciplina->id,
                'periodo' => $dados['periodo'],
            ],
            [
                'bloqueado' => (bool) $dados['bloqueado'],
                'bloqueado_por' => $request->user()->id,
            ]
        );

        return redirect()->route('notas.index', [
            'turma_id' => $turma->id,
            'disciplina_id' => $disciplina->id,
            'periodo' => $dados['periodo'],
        ])->with(
            'sucesso',
            $dados['bloqueado'] ? 'Pauta fechada para alterações.' : 'Pauta reaberta para alterações.'
        );
    }

    public function exportarPdf(Request $request)
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['required', 'integer', 'exists:disciplinas,id'],
            'periodo' => ['required', Rule::in(self::PERIODOS)],
        ]);

        $turma = $this->turmaAutorizada($request, $dados['turma_id']);
        $turma->load(['classe.nivelEnsino', 'anoLectivo', 'curso', 'sala']);
        $disciplina = $this->disciplinasCurriculares($turma)
            ->whereKey($dados['disciplina_id'])
            ->firstOrFail();

        if ($request->user()->isProfessor()) {
            abort_unless(
                $turma->disciplinas()
                    ->whereKey($disciplina->id)
                    ->wherePivot('user_id', $request->user()->id)
                    ->exists(),
                403
            );
        }
        $matriculas = Matricula::with('aluno')
            ->where('turma_id', $turma->id)
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')
            ->orderBy('id')
            ->get();

        $periodos = [
            '1_trimestre' => '1.º Trimestre',
            '2_trimestre' => '2.º Trimestre',
            '3_trimestre' => '3.º Trimestre',
        ];
        $indicePeriodoSelecionado = array_search($dados['periodo'], array_keys($periodos), true);
        $periodosAteSelecionado = array_slice(
            array_keys($periodos),
            0,
            $indicePeriodoSelecionado + 1
        );

        $notas = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
            ->where('disciplina_id', $disciplina->id)
            ->whereIn('periodo', $periodosAteSelecionado)
            ->get()
            ->groupBy('matricula_id')
            ->map(fn ($notasMatricula) => $notasMatricula->keyBy('periodo'));

        $criterios = $this->criteriosDaTurma($turma, app(CalculadoraNotas::class));
        
        // ✅ NOVO: Buscar o professor responsável pela disciplina nesta turma
        $professor = $turma->professores()
            ->wherePivot('disciplina_id', $disciplina->id)
            ->first();

        $brasaoPath = resource_path('img/REPU.jpg');
        $brasaoBase64 = file_exists($brasaoPath)
            ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($brasaoPath))
            : null;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdfs.mini-pauta', [
            'turma' => $turma,
            'disciplina' => $disciplina,
            'professor' => $professor, // ✅ Passar para a view
            'matriculas' => $matriculas,
            'notas' => $notas,
            'criterios' => $criterios,
            'temExame' => ! $criterios['qualitativo']
                && CalculadoraResultadoAnual::temExame((int) ($turma->classe?->ordem ?? 0), $disciplina->tem_exame),
            'mediasFinais' => $dados['periodo'] === '3_trimestre' && ! $criterios['qualitativo']
                ? $this->mediasFinais($matriculas, $disciplina, (int) ($turma->classe?->ordem ?? 0))
                : collect(),
            'periodos' => $periodos,
            'periodo' => $dados['periodo'],
            'periodoLabel' => $periodos[$dados['periodo']],
            'escola' => Configuracao::first(),
            'brasaoBase64' => $brasaoBase64,
            'emitidoEm' => now(),
        ]);

        $response = $pdf->setPaper('a4', 'landscape')->stream('mini-pauta.pdf');
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }

    /**
     * MFD/MFED de cada matrícula na disciplina, indexada pelo id da matrícula.
     */
    private function mediasFinais($matriculas, Disciplina $disciplina, int $ordemClasse)
    {
        return Nota::whereIn('matricula_id', $matriculas->pluck('id'))
            ->where('disciplina_id', $disciplina->id)
            ->get()
            ->groupBy('matricula_id')
            ->map(function ($notas) use ($disciplina, $ordemClasse) {
                $notas = $notas->keyBy('periodo');

                return CalculadoraResultadoAnual::mediaFinal(
                    $ordemClasse,
                    $disciplina->tem_exame,
                    $notas->get('1_trimestre')?->media_final,
                    $notas->get('2_trimestre')?->media_final,
                    $notas->get('3_trimestre')?->media_final,
                    $notas->get('3_trimestre')?->exame
                );
            });
    }

    private function turmaAutorizada(Request $request, int $turmaId): Turma
    {
        $query = Turma::query();

        if ($request->user()->isProfessor()) {
            $query->whereHas('disciplinas', function ($disciplinas) use ($request) {
                $disciplinas->where('turma_disciplina_professor.user_id', $request->user()->id);
            });
        } elseif (! $request->user()->isDirecao()) {
            abort(403);
        }

        return $query->findOrFail($turmaId);
    }

    private function disciplinasCurriculares(Turma $turma)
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

        return $query;
    }

    private function criteriosDaTurma(Turma $turma, CalculadoraNotas $calculadora): array
    {
        $turma->loadMissing('classe.nivelEnsino');
        $classe = $turma->classe;

        return $calculadora->criterios(
            $classe?->nivelEnsino?->nome,
            $classe?->ordem === null ? null : (int) $classe->ordem
        );
    }

    private function notaOpcional(array $valores, string $campo): ?float
    {
        return isset($valores[$campo]) && $valores[$campo] !== ''
            ? (float) $valores[$campo]
            : null;
    }
}