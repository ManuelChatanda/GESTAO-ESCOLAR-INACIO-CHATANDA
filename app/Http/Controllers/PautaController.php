<?php

namespace App\Http\Controllers;

use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Models\Classe;
use App\Services\CalculadoraNotas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public function pdf(Request $request)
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

        $registos = $matriculas->map(function (Matricula $matricula) use ($disciplinas, $notas) {
            $resultados = [];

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
                ];
            }

            return [
                'aluno' => $matricula->aluno,
                'resultados' => $resultados,
            ];
        });

        $criterios = app(\App\Services\CalculadoraNotas::class)->criterios(
            $turma->classe?->nivelEnsino?->nome,
            $turma->classe?->ordem === null ? null : (int) $turma->classe->ordem
        );

        $pdf = Pdf::loadView('pautas.pdf', [
            'turma' => $turma,
            'disciplinas' => $disciplinas,
            'registos' => $registos,
            'periodos' => self::PERIODOS,
            'criterios' => $criterios,
            'emitidoEm' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('pauta-final-' . $turma->id . '.pdf');
    }

    public function resultadoAnual(Request $request, CalculadoraNotas $calculadora)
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
        $classes = Classe::with('nivelEnsino')->orderBy('ordem')->get();
        $criterios = null;

        if ($turmaSelecionada) {
            $disciplinas = $this->disciplinasDaTurma($turmaSelecionada)->get();
            $criterios = app(CalculadoraNotas::class)->criterios(
                $turmaSelecionada->classe?->nivelEnsino?->nome,
                $turmaSelecionada->classe?->ordem === null ? null : (int) $turmaSelecionada->classe->ordem
            );
            $matriculas = Matricula::with(['aluno', 'resultadoAnual.classeSeguinte'])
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

            $resultadosAlunos = $matriculas->map(function (Matricula $matricula) use ($disciplinas, $notas, $criterios, $calculadora) {
                $detalhes = [];
                $aprovadas = 0;
                $abaixoDoCriterio = 0;
                $pendentes = 0;
                $completas = 0;

                foreach ($disciplinas as $disciplina) {
                    $notasTrimestrais = collect(array_keys(self::PERIODOS))->map(
                        fn ($periodo) => $notas->get("{$matricula->id}:{$disciplina->id}:{$periodo}")
                    );

                    if ($criterios['qualitativo']) {
                        $completo = $notasTrimestrais->every(fn ($nota) => filled($nota?->classificacao_qualitativa));
                        $situacao = $completo ? 'Classificações completas' : 'Pendente';
                        $mediaAnual = null;
                        $classificacoes = $notasTrimestrais->map(
                            fn ($nota) => $nota?->classificacao_qualitativa
                                ? CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS[$nota->classificacao_qualitativa]
                                : '—'
                        )->all();
                        $completas += $completo ? 1 : 0;
                        $pendentes += $completo ? 0 : 1;
                    } else {
                        $medias = $notasTrimestrais->pluck('media_final');
                        $mediaAnual = $medias->count() === count(self::PERIODOS)
                            && $medias->every(fn ($media) => $media !== null)
                                ? round($medias->map(fn ($media) => (float) $media)->avg())
                                : null;
                        $situacao = $mediaAnual === null
                            ? 'Pendente'
                            : $calculadora->situacao((float) $mediaAnual, $criterios['aprovacao']);
                        $classificacoes = [];
                        if ($situacao === 'aprovado') {
                            $aprovadas++;
                        } elseif ($situacao === 'reprovado') {
                            $abaixoDoCriterio++;
                        } else {
                            $pendentes++;
                        }
                    }

                    $detalhes[] = [
                        'disciplina' => $disciplina->nome,
                        'media_anual' => $mediaAnual,
                        'classificacoes' => $classificacoes,
                        'situacao' => $situacao,
                    ];
                }

                return [
                    'matricula' => $matricula,
                    'detalhes' => $detalhes,
                    'aprovadas' => $aprovadas,
                    'abaixo_do_criterio' => $abaixoDoCriterio,
                    'pendentes' => $pendentes,
                    'completas' => $completas,
                ];
            });
        }

        return view('pautas.resultado-anual', compact(
            'turmas',
            'turmaSelecionada',
            'disciplinas',
            'resultadosAlunos',
            'classes',
            'criterios'
        ));
    }

    public function guardarResultadoAnual(Request $request, Matricula $matricula)
    {
        abort_unless($request->user()->isDirecao(), 403);
        abort_unless($matricula->estado === 'ativa', 422, 'Só é possível registar resultado para matrícula ativa.');

        $dados = $request->validate([
            'resultado' => ['required', Rule::in(['pendente', 'transita', 'repete', 'conclui'])],
            'classe_seguinte_id' => [
                Rule::requiredIf(in_array($request->input('resultado'), ['transita', 'repete'], true)),
                'nullable',
                'integer',
                'exists:classes,id',
            ],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);

        $classeSeguinteId = in_array($dados['resultado'], ['transita', 'repete'], true)
            ? $dados['classe_seguinte_id']
            : null;

        ResultadoAnual::updateOrCreate(
            ['matricula_id' => $matricula->id],
            [
                'resultado' => $dados['resultado'],
                'classe_seguinte_id' => $classeSeguinteId,
                'observacao' => $dados['observacao'] ?? null,
                'decidido_por' => $request->user()->id,
                'decidido_em' => now(),
            ]
        );

        return redirect()->route('pautas.resultado-anual', [
            'turma_id' => $matricula->turma_id,
        ])->with('sucesso', 'Resultado anual registado.');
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
