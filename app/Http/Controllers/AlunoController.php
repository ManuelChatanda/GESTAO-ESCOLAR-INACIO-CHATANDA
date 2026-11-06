<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAlunoRequest;
use App\Models\Aluno;
use App\Models\Turma;
use App\Models\AnoLectivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AlunoController extends Controller
{
    // Listagem + pesquisa (RF07) + Filtros + Renovação em Lote
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'pesquisa' => ['nullable', 'string', 'max:150'],
            'tipo_aluno' => ['nullable', 'string', 'in:novo,antigo,transferido,concluinte'],
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
            'ano_lectivo_id' => ['nullable', 'integer', 'exists:ano_lectivos,id'],
            'estado' => ['nullable', 'string', 'in:ativo,transferido,desistente,concluido'],
        ]);

        $query = Aluno::query();

        // Pesquisa
        if (!empty($filtros['pesquisa'])) {
            $termo = $filtros['pesquisa'];
            $query->where(function ($q) use ($termo) {
                $q->where('nome_completo', 'like', "%{$termo}%")
                  ->orWhere('numero_matricula', 'like', "%{$termo}%")
                  ->orWhere('numero_bi', 'like', "%{$termo}%");
            });
        }

        // Filtro por tipo_aluno
        if (!empty($filtros['tipo_aluno'])) {
            $query->where('tipo_aluno', $filtros['tipo_aluno']);
        }

        if (!empty($filtros['turma_id']) || !empty($filtros['ano_lectivo_id'])) {
            $query->whereHas('matriculas', function ($matricula) use ($filtros) {
                $matricula->where('estado', 'ativa')
                    ->when(!empty($filtros['turma_id']), fn ($q) => $q->where('turma_id', $filtros['turma_id']))
                    ->when(!empty($filtros['ano_lectivo_id']), fn ($q) => $q->where('ano_lectivo_id', $filtros['ano_lectivo_id']));
            });
        }

        if (!empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }

        $alunos = $query->withCount('matriculas')->orderBy('nome_completo')->paginate(20)->withQueryString();

        // Enviar as variáveis para os filtros
        $turmas = Turma::with(['classe', 'anoLectivo'])->orderBy('nome')->get();
        $anosLectivos = AnoLectivo::orderByDesc('designacao')->get();

        return view('alunos.index', compact('alunos', 'turmas', 'anosLectivos'));
    }

    // Formulário de criação
    public function create()
    {
        return view('alunos.create');
    }

    // Gravar os dados pessoais antes de iniciar a matrícula anual.
    public function store(StoreAlunoRequest $request)
    {
        $dados = $request->validated();
        $dados['numero_matricula'] = $this->gerarNumeroMatricula();
        $dados['estado'] = 'ativo';
        $dados['created_by'] = Auth::id();

        $aluno = Aluno::create($dados);

        return redirect()
            ->route('matriculas.create', $aluno)
            ->with('sucesso', "Aluno '{$aluno->nome_completo}' cadastrado. Conclua agora a matrícula na turma.");
    }

    // Ver ficha do aluno (RF04)
    public function show(Aluno $aluno)
    {
        $aluno->load([
            'matriculas.turma.classe',
            'matriculas.anoLectivo',
            'matriculas.transferencias.turmaOrigem',
            'matriculas.transferencias.turmaDestino',
        ]);

        return view('alunos.show', compact('aluno'));
    }

    // Formulário de edição
    public function edit(Aluno $aluno)
    {
        return view('alunos.edit', compact('aluno'));
    }

    // Gravar alterações (RF03)
    public function update(StoreAlunoRequest $request, Aluno $aluno)
    {
        $dados = $request->validated();
        $dados['updated_by'] = Auth::id();

        $aluno->update($dados);

        return redirect()
            ->route('alunos.show', $aluno)
            ->with('sucesso', 'Dados atualizados com sucesso!');
    }

    // Inativar aluno (RF05) - soft delete lógico
    public function destroy(Aluno $aluno)
    {
        $aluno->update([
            'estado' => 'transferido',
            'updated_by' => Auth::id(),
        ]);

        return redirect()
            ->route('alunos.index')
            ->with('sucesso', 'Aluno inativado. O histórico foi preservado.');
    }

    // ✅ NOVO: Método que recebe a seleção da lista e manda para o lote
    public function renovarLote(Request $request)
    {
        $dados = $request->validate([
            'alunos' => 'required|array|min:1',
            'alunos.*' => 'exists:alunos,id',
        ], [
            'alunos.required' => 'Selecione pelo menos 1 aluno.',
        ]);

        return redirect()
            ->route('matriculas.renovacao-lote')
            ->with('info', count($dados['alunos']) . ' aluno(s) selecionado(s). Escolha a turma de destino.');
    }

    // Gera número de matrícula sequencial (ex: 2026-0001)
    private function gerarNumeroMatricula(): string
    {
        $ano = date('Y');
        $ultimo = Aluno::withTrashed()
            ->where('numero_matricula', 'like', "{$ano}-%")
            ->orderByDesc('numero_matricula')
            ->first();

        if ($ultimo) {
            $sequencia = (int) substr($ultimo->numero_matricula, -4) + 1;
        } else {
            $sequencia = 1;
        }

        return sprintf('%s-%04d', $ano, $sequencia);
    }
}