<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMatriculaRequest;
use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Matricula;
use App\Models\TransferenciaMatricula;
use App\Models\Turma;
use App\Services\MatriculaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MatriculaController extends Controller
{
    public function __construct(
        protected MatriculaService $matriculaService
    ) {}

    // ============================================================
    // FORMA 1 — MATRÍCULA INICIAL (ALUNO NOVO)
    // ============================================================

    public function create(Request $request, ?Aluno $aluno = null)
    {
        if ($aluno && $aluno->matriculas()->exists()) {
            return redirect()->route('matriculas.renovar.create', $aluno);
        }

        $alunoId = $aluno?->id ?? $request->aluno_id;
        $turmaId = $request->query('turma_id');

        $alunos = $aluno
            ? collect([$aluno])
            : Aluno::where('estado', 'ativo')
                ->whereDoesntHave('matriculas')
                ->orderBy('nome_completo')
                ->get();

        $turmas = Turma::with(['classe', 'anoLectivo'])
            ->withCount(['matriculas as matriculas_ativas_count' => fn ($query) => $query->where('estado', 'ativa')])
            ->whereHas('anoLectivo', fn ($query) => $query->where('ativo', true))
            ->when($turmaId, fn ($query) => $query->whereKey($turmaId))
            ->orderBy('nome')
            ->get();

        return view('matriculas.create', [
            'aluno' => $aluno,
            'alunoId' => $alunoId,
            'turmaId' => $turmaId,
            'alunos' => $alunos,
            'turmas' => $turmas,
            'alunoFixado' => $aluno !== null,
            'renovacao' => false,
            'renovacaoConcluida' => false,
            'decisaoAnual' => null,
            'classeRecomendada' => null,
        ]);
    }

    public function store(StoreMatriculaRequest $request)
    {
        $dados = $request->validated();
        $aluno = Aluno::findOrFail($dados['aluno_id']);

        $matricula = DB::transaction(function () use ($aluno, $dados) {
            $matricula = $this->criarMatricula(
                $aluno,
                $dados['turma_id'],
                $dados['data_matricula'],
                false,
                $dados['mes_adiantado'] ?? now()->month,
                $dados['ano_adiantado'] ?? now()->year
            );

            $this->matriculaService->emitirTaxasDaMatricula($matricula);

            return $matricula;
        });

        return redirect()
            ->route('matriculas.show', $matricula)
            ->with('sucesso', 'Matrícula criada e taxas emitidas com sucesso!');
    }

    // ============================================================
    // FORMA 1 — RENOVAÇÃO INDIVIDUAL (ALUNO ANTIGO)
    // ============================================================

    public function createRenovacao(Aluno $aluno)
    {
        $historico = $aluno->matriculas()->with(['anoLectivo', 'resultadoAnual.classeSeguinte'])->get();
        $ultimaMatricula = $historico
            ->sortBy(fn ($matricula) => $matricula->anoLectivo?->data_inicio?->timestamp ?? 0)
            ->last();

        abort_unless($ultimaMatricula?->anoLectivo, 422, 'O aluno ainda não tem matrícula anterior para renovar.');

        $decisaoAnual = $ultimaMatricula->resultadoAnual;
        $renovacaoConcluida = $decisaoAnual?->resultado === 'conclui';
        $classeRecomendada = in_array($decisaoAnual?->resultado, ['transita', 'repete'], true)
            ? $decisaoAnual->classeSeguinte
            : null;

        $turmas = Turma::with(['classe', 'anoLectivo'])
            ->withCount(['matriculas as matriculas_ativas_count' => fn ($query) => $query->where('estado', 'ativa')])
            ->whereDoesntHave('matriculas', fn ($query) => $query->where('aluno_id', $aluno->id))
            ->whereHas('anoLectivo', fn ($query) => $query->whereDate('data_inicio', '>', $ultimaMatricula->anoLectivo->data_inicio))
            ->when($renovacaoConcluida, fn ($query) => $query->whereRaw('1 = 0'))
            ->when($classeRecomendada, fn ($query) => $query->where('classe_id', $classeRecomendada->id))
            ->orderBy('nome')
            ->get();

        $turmaId = $turmas
            ->first(fn ($turma) => $turma->matriculas_ativas_count < $turma->capacidade_maxima)
            ?->id;

        return view('matriculas.create', [
            'aluno' => $aluno,
            'alunoId' => $aluno->id,
            'turmaId' => $turmaId,
            'alunos' => collect([$aluno]),
            'turmas' => $turmas,
            'alunoFixado' => true,
            'renovacao' => true,
            'renovacaoConcluida' => $renovacaoConcluida,
            'decisaoAnual' => $decisaoAnual,
            'classeRecomendada' => $classeRecomendada,
        ]);
    }

    public function storeRenovacao(Request $request, Aluno $aluno)
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
            'data_matricula' => ['required', 'date'],
            'mes_adiantado' => ['required', 'integer', 'between:1,12'],
            'ano_adiantado' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        $matricula = DB::transaction(function () use ($aluno, $dados) {
            if ($aluno->tipo_aluno !== 'antigo') {
                $aluno->update(['tipo_aluno' => 'antigo']);
                $aluno->refresh();
            }

            $matricula = $this->criarMatricula(
                $aluno,
                $dados['turma_id'],
                $dados['data_matricula'],
                true,
                $dados['mes_adiantado'],
                $dados['ano_adiantado']
            );

            $this->matriculaService->emitirTaxasDaMatricula($matricula);

            return $matricula;
        });

        return redirect()
            ->route('matriculas.show', $matricula)
            ->with('sucesso', 'Matrícula renovada e taxas emitidas com sucesso!');
    }

    // ============================================================
    // FORMA 2 — RENOVAÇÃO EM LOTE POR TURMA
    // ============================================================

    public function renovacaoLoteForm(Request $request)
    {
        $anoActivo = AnoLectivo::where('ativo', true)->firstOrFail();

        $anosAnteriores = AnoLectivo::where('id', '!=', $anoActivo->id)
            ->orderByDesc('data_fim')
            ->get();

        $turmasOrigem = Turma::with(['classe', 'anoLectivo'])
            ->whereIn('ano_lectivo_id', $anosAnteriores->pluck('id'))
            ->orderBy('nome')
            ->get();

        $turmasDestino = Turma::with(['classe', 'anoLectivo'])
            ->where('ano_lectivo_id', $anoActivo->id)
            ->orderBy('nome')
            ->get();

        $alunos = collect();

        if ($request->filled('turma_origem_id')) {
            $alunos = Matricula::with(['aluno', 'resultadoAnual.classeSeguinte'])
                ->where('turma_id', $request->turma_origem_id)
                ->where('estado', 'ativa')
                ->get()
                ->map(fn ($m) => [
                    'matricula' => $m,
                    'aluno' => $m->aluno,
                    'decisao' => $m->resultadoAnual,
                ]);
        }

        return view('matriculas.renovacao-lote', compact(
            'anoActivo', 'turmasOrigem', 'turmasDestino', 'alunos'
        ));
    }

    public function renovacaoLoteStore(Request $request)
    {
        $dados = $request->validate([
            'turma_destino_id' => 'required|exists:turmas,id',
            'data_matricula' => 'required|date',
            'mes_adiantado' => 'required|integer|between:1,12',
            'ano_adiantado' => 'required|integer|min:2020|max:2100',
            'alunos' => 'required|array|min:1',
            'alunos.*' => 'exists:alunos,id',
        ]);

        $turmaDestino = Turma::with('anoLectivo')->findOrFail($dados['turma_destino_id']);
        $renovados = 0;
        $erros = [];

        DB::transaction(function () use ($dados, $turmaDestino, &$renovados, &$erros) {
            foreach ($dados['alunos'] as $alunoId) {
                $aluno = Aluno::findOrFail($alunoId);

                // ✅ CORREÇÃO CRÍTICA: Procurar a matrícula cujo ano letivo é ANTERIOR ao ano de destino
                $ultimaMatricula = $aluno->matriculas()
                    ->whereHas('anoLectivo', function($q) use ($turmaDestino) {
                        $q->where('data_inicio', '<', $turmaDestino->anoLectivo->data_inicio);
                    })
                    ->orderByDesc('id')
                    ->first();
                    
                $decisao = $ultimaMatricula?->resultadoAnual;

                if (!$decisao || $decisao->resultado === 'pendente') {
                    $erros[] = "{$aluno->nome_completo}: sem decisão anual";
                    continue;
                }

                if ($decisao->resultado === 'conclui') {
                    $erros[] = "{$aluno->nome_completo}: concluiu o ciclo";
                    continue;
                }

                $existe = Matricula::where('aluno_id', $alunoId)
                    ->where('ano_lectivo_id', $turmaDestino->ano_lectivo_id)
                    ->exists();

                if ($existe) {
                    $erros[] = "{$aluno->nome_completo}: já tem matrícula neste ano";
                    continue;
                }

                if ($aluno->tipo_aluno !== 'antigo') {
                    $aluno->update(['tipo_aluno' => 'antigo']);
                    $aluno->refresh();
                }

                $matricula = Matricula::create([
                    'aluno_id' => $alunoId,
                    'turma_id' => $turmaDestino->id,
                    'ano_lectivo_id' => $turmaDestino->ano_lectivo_id,
                    'data_matricula' => $dados['data_matricula'],
                    'estado' => 'ativa',
                    'tipo_operacao' => 'confirmacao',
                    'primeira_matricula' => false,
                    'mes_adiantado' => $dados['mes_adiantado'],
                    'ano_adiantado' => $dados['ano_adiantado'],
                ]);

                $this->matriculaService->emitirTaxasDaMatricula($matricula);

                $renovados++;
            }
        });

        $mensagem = "✅ {$renovados} aluno(s) renovado(s).";
        if (count($erros) > 0) {
            $mensagem .= " ⚠️ " . count($erros) . " ignorado(s): " . implode(' | ', array_slice($erros, 0, 5));
            if (count($erros) > 5) {
                $mensagem .= " e mais " . (count($erros) - 5) . "...";
            }
        }

        return redirect()
            ->route('matriculas.renovacao-lote')
            ->with('sucesso', $mensagem);
    }

    // ============================================================
    // VISUALIZAÇÃO / CANCELAMENTO
    // ============================================================

    public function show(Matricula $matricula)
    {
        $matricula->load([
            'aluno',
            'turma.classe',
            'turma.sala',
            'anoLectivo',
            'mensalidades.pagamentos',
        ]);

        $total = $matricula->mensalidades->sum('valor');
        $pago = $matricula->mensalidades->sum(fn($m) => $m->total_pago);
        $saldo = $total - $pago;

        return view('matriculas.show', compact(
            'matricula', 'total', 'pago', 'saldo'
        ));
    }

    public function destroy(Matricula $matricula)
    {
        $matricula->update(['estado' => 'cancelada']);

        return redirect()
            ->back()
            ->with('sucesso', 'Matrícula cancelada com sucesso.');
    }

    // ============================================================
    // MÉTODO PRIVADO — CRIAR MATRÍCULA
    // ============================================================

    private function criarMatricula(
        Aluno $aluno,
        int $turmaId,
        string $dataMatricula,
        bool $renovacao,
        int $mesAdiantado,
        int $anoAdiantado
    ): Matricula {
        return DB::transaction(function () use (
            $aluno, $turmaId, $dataMatricula, $renovacao, $mesAdiantado, $anoAdiantado
        ) {
            $aluno = Aluno::whereKey($aluno->id)->lockForUpdate()->firstOrFail();
            $turma = Turma::with('anoLectivo')->whereKey($turmaId)->lockForUpdate()->firstOrFail();

            if (! $turma->anoLectivo) {
                throw ValidationException::withMessages(['turma_id' => 'A turma não tem um ano letivo válido.']);
            }

            $historico = $aluno->matriculas()->with('anoLectivo')->get();
            if ($renovacao) {
                $ultimaMatricula = $historico
                    ->sortBy(fn ($matricula) => $matricula->anoLectivo?->data_inicio?->timestamp ?? 0)
                    ->last();

                if (! $ultimaMatricula?->anoLectivo || $turma->anoLectivo->data_inicio->lessThanOrEqualTo($ultimaMatricula->anoLectivo->data_inicio)) {
                    throw ValidationException::withMessages([
                        'turma_id' => 'A renovação deve ser feita para um ano letivo posterior ao último do aluno.',
                    ]);
                }

                $decisaoAnual = $ultimaMatricula->resultadoAnual;
                if ($decisaoAnual?->resultado === 'conclui') {
                    throw ValidationException::withMessages([
                        'turma_id' => 'A direção registou a conclusão do ciclo. Não é possível renovar esta matrícula.',
                    ]);
                }

                if (in_array($decisaoAnual?->resultado, ['transita', 'repete'], true)) {
                    if (! $decisaoAnual->classe_seguinte_id || $turma->classe_id !== $decisaoAnual->classe_seguinte_id) {
                        throw ValidationException::withMessages([
                            'turma_id' => 'A turma escolhida não corresponde à classe seguinte registada pela direção.',
                        ]);
                    }
                }
            } else {
                if ($historico->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'aluno_id' => 'Este aluno já tem histórico. Use a opção Renovar matrícula.',
                    ]);
                }

                if (! $turma->anoLectivo->ativo) {
                    throw ValidationException::withMessages([
                        'turma_id' => 'A matrícula inicial deve ser feita numa turma do ano letivo atual.',
                    ]);
                }
            }

            if (Matricula::where('aluno_id', $aluno->id)->where('ano_lectivo_id', $turma->ano_lectivo_id)->exists()) {
                throw ValidationException::withMessages([
                    'turma_id' => 'Já existe uma matrícula deste aluno neste ano letivo. Use Transferir turma se necessário.',
                ]);
            }

            $ocupacao = Matricula::where('turma_id', $turma->id)
                ->where('estado', 'ativa')
                ->count();

            if ($ocupacao >= $turma->capacidade_maxima) {
                throw ValidationException::withMessages([
                    'turma_id' => 'Esta turma atingiu a capacidade máxima. Selecione outra turma.',
                ]);
            }

            return Matricula::create([
                'aluno_id' => $aluno->id,
                'turma_id' => $turma->id,
                'ano_lectivo_id' => $turma->ano_lectivo_id,
                'data_matricula' => $dataMatricula,
                'estado' => 'ativa',
                'tipo_operacao' => $aluno->precisaMatricula() ? 'matricula' : 'confirmacao',
                'primeira_matricula' => $aluno->matriculas()->count() === 0,
                'mes_adiantado' => $mesAdiantado,
                'ano_adiantado' => $anoAdiantado,
            ]);
        });
    }
}