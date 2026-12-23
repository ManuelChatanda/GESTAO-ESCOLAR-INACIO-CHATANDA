<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Presenca;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PresencaController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['nullable', 'integer', 'exists:disciplinas,id'],
            'data' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $utilizador = $request->user();
        $turmasQuery = Turma::with(['classe', 'anoLectivo'])->orderBy('nome');

        if ($utilizador->isProfessor()) {
            $turmasQuery->whereHas('disciplinas', function ($query) use ($utilizador) {
                $query->where('turma_disciplina_professor.user_id', $utilizador->id);
            });
        }

        $turmas = $turmasQuery->get();
        $turma = null;
        $disciplinas = collect();
        $matriculas = collect();
        $presencas = collect();
        $data = $request->input('data', now()->toDateString());

        if ($request->filled('turma_id')) {
            $turma = (clone $turmasQuery)->whereKey($request->integer('turma_id'))->firstOrFail();
            $disciplinasQuery = $turma->disciplinas()->orderBy('nome');
            if ($utilizador->isProfessor()) {
                $disciplinasQuery->wherePivot('user_id', $utilizador->id);
            }
            $disciplinas = $disciplinasQuery->get();

            if ($request->filled('disciplina_id')) {
                abort_unless($disciplinas->contains('id', $request->integer('disciplina_id')), 403);

                $matriculas = Matricula::with('aluno')
                    ->where('turma_id', $turma->id)
                    ->where('ano_lectivo_id', $turma->ano_lectivo_id)
                    ->where('estado', 'ativa')
                    ->porNomeDoAluno()
                    ->get();
                $presencas = Presenca::whereIn('matricula_id', $matriculas->pluck('id'))
                    ->where('disciplina_id', $request->integer('disciplina_id'))
                    ->whereDate('data', $data)
                    ->get()
                    ->keyBy('matricula_id');
            }
        }

        return view('presencas.index', compact('turmas', 'turma', 'disciplinas', 'matriculas', 'presencas', 'data'));
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['required', 'integer', 'exists:disciplinas,id'],
            'data' => ['required', 'date', 'before_or_equal:today'],
            'presencas' => ['required', 'array', 'min:1'],
            'presencas.*' => ['required', Rule::in(['presente', 'falta', 'falta_justificada', 'atraso'])],
            'observacoes' => ['nullable', 'array'],
            'observacoes.*' => ['nullable', 'string', 'max:500'],
        ]);

        $turma = Turma::findOrFail($dados['turma_id']);
        $utilizador = $request->user();
        $disciplinaQuery = $turma->disciplinas()->whereKey($dados['disciplina_id']);

        if ($utilizador->isProfessor()) {
            $disciplinaQuery->wherePivot('user_id', $utilizador->id);
        }

        abort_unless($disciplinaQuery->exists(), 403);

        $matriculas = Matricula::where('turma_id', $turma->id)
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')
            ->pluck('id');
        abort_if(
            collect(array_keys($dados['presencas']))->diff($matriculas)->isNotEmpty(),
            422,
            'A lista contém aluno que não está matriculado nesta turma.'
        );
        abort_if(
            $matriculas->diff(array_keys($dados['presencas']))->isNotEmpty(),
            422,
            'A chamada deve incluir todos os alunos ativos da turma.'
        );

        $faltasContam = Configuracao::regrasDeAvaliacao()['faltas'];

        DB::transaction(function () use ($dados, $matriculas, $utilizador, $faltasContam) {
            foreach ($dados['presencas'] as $matriculaId => $estado) {
                if (! $matriculas->contains((int) $matriculaId)) {
                    continue;
                }

                $presenca = Presenca::updateOrCreate(
                    [
                        'matricula_id' => $matriculaId,
                        'disciplina_id' => $dados['disciplina_id'],
                        'data' => $dados['data'],
                    ],
                    [
                        'estado' => $estado,
                        'observacao' => $dados['observacoes'][$matriculaId] ?? null,
                        'marcado_por' => $utilizador->id,
                    ]
                );

                if ($faltasContam && ($presenca->wasRecentlyCreated || $presenca->wasChanged('estado'))) {
                    ResultadoAnual::anularConfirmacao((int) $matriculaId);
                }
            }
        });

        return redirect()
            ->route('presencas.index', [
                'turma_id' => $turma->id,
                'disciplina_id' => $dados['disciplina_id'],
                'data' => $dados['data'],
            ])
            ->with('sucesso', $faltasContam
                ? 'Chamada guardada com sucesso. As faltas contam para o resultado anual.'
                : 'Chamada guardada com sucesso. A assiduidade não altera automaticamente a decisão anual.');
    }

    public function relatorio(Request $request)
    {
        return view('presencas.relatorio', $this->dadosRelatorio($request));
    }

    public function exportarRelatorio(Request $request): StreamedResponse
    {
        $dados = $this->dadosRelatorio($request);

        return response()->streamDownload(function () use ($dados) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, ['Aluno', 'Turma', 'Disciplina', 'Aulas registadas', 'Presenças', 'Faltas', 'Faltas justificadas', 'Atrasos', 'Assiduidade (%)'], ';');

            foreach ($dados['resumo'] as $linha) {
                fputcsv($saida, [
                    $linha['aluno'],
                    $linha['turma'],
                    $linha['disciplina'],
                    $linha['total'],
                    $linha['presente'],
                    $linha['falta'],
                    $linha['falta_justificada'],
                    $linha['atraso'],
                    number_format($linha['percentagem'], 1, ',', ''),
                ], ';');
            }

            fclose($saida);
        }, 'relatorio-assiduidade-' . $dados['filtros']['data_inicio'] . '-' . $dados['filtros']['data_fim'] . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function dadosRelatorio(Request $request): array
    {
        $filtros = $request->validate([
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['nullable', 'integer', 'exists:disciplinas,id'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'estado' => ['nullable', Rule::in(['presente', 'falta', 'falta_justificada', 'atraso'])],
        ]);
        $filtros['data_inicio'] = $filtros['data_inicio'] ?? now()->startOfMonth()->toDateString();
        $filtros['data_fim'] = $filtros['data_fim'] ?? today()->toDateString();
        $utilizador = $request->user();

        $turmasQuery = Turma::with(['classe', 'anoLectivo'])->orderBy('nome');
        $disciplinasQuery = Disciplina::query()->orderBy('nome');
        if ($utilizador->isProfessor()) {
            $turmasQuery->whereHas('disciplinas', fn ($query) => $query->where('turma_disciplina_professor.user_id', $utilizador->id));
            $disciplinasQuery->whereHas('turmas', fn ($query) => $query->where('turma_disciplina_professor.user_id', $utilizador->id));
        }
        if (isset($filtros['turma_id'])) {
            $disciplinasQuery->whereHas('turmas', function ($query) use ($filtros, $utilizador) {
                $query->where('turmas.id', $filtros['turma_id']);
                if ($utilizador->isProfessor()) {
                    $query->where('turma_disciplina_professor.user_id', $utilizador->id);
                }
            });
        }

        $consulta = Presenca::with(['matricula.aluno', 'matricula.turma', 'disciplina'])
            ->whereBetween('data', [$filtros['data_inicio'], $filtros['data_fim']])
            ->when(isset($filtros['turma_id']), fn ($query) => $query->whereHas('matricula', fn ($matricula) => $matricula->where('turma_id', $filtros['turma_id'])))
            ->when(isset($filtros['disciplina_id']), fn ($query) => $query->where('disciplina_id', $filtros['disciplina_id']));

        if ($utilizador->isProfessor()) {
            $consulta->whereHas('disciplina.turmas', function ($query) use ($utilizador, $filtros) {
                $query->where('turma_disciplina_professor.user_id', $utilizador->id);
                if (isset($filtros['turma_id'])) {
                    $query->where('turmas.id', $filtros['turma_id']);
                }
            });
        }

        $registosPorMatricula = $consulta->orderBy('data')->get()->groupBy('matricula_id');
        $resumo = $registosPorMatricula->map(function ($registos) {
                $primeiro = $registos->first();
                $total = $registos->count();
                $presente = $registos->where('estado', 'presente')->count();
                $atraso = $registos->where('estado', 'atraso')->count();

                return [
                    'aluno' => $primeiro->matricula?->aluno?->nome_completo ?? 'Aluno removido',
                    'turma' => $primeiro->matricula?->turma?->nome ?? '—',
                    'disciplina' => $registos->pluck('disciplina.nome')->filter()->unique()->implode(', ') ?: '—',
                    'total' => $total,
                    'presente' => $presente,
                    'falta' => $registos->where('estado', 'falta')->count(),
                    'falta_justificada' => $registos->where('estado', 'falta_justificada')->count(),
                    'atraso' => $atraso,
                    'percentagem' => $total > 0 ? (($presente + $atraso) / $total) * 100 : 0,
                ];
            });

        if (isset($filtros['estado'])) {
            $resumo = $resumo->filter(fn ($linha, $matriculaId) =>
                $registosPorMatricula->get($matriculaId)->contains('estado', $filtros['estado'])
            );
        }
        $resumo = $resumo->values();

        return [
            'filtros' => $filtros,
            'resumo' => $resumo,
            'turmas' => $turmasQuery->get(),
            'disciplinas' => $disciplinasQuery->get(),
            'totalRegistos' => $resumo->sum('total'),
        ];
    }
}
