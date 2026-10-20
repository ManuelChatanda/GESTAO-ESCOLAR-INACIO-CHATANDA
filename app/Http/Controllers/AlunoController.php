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
        $query = Aluno::query();

        // Pesquisa
        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;
            $query->where(function ($q) use ($termo) {
                $q->where('nome_completo', 'like', "%{$termo}%")
                  ->orWhere('numero_matricula', 'like', "%{$termo}%")
                  ->orWhere('numero_bi', 'like', "%{$termo}%");
            });
        }

        // Filtro por tipo_aluno
        if ($request->filled('tipo_aluno')) {
            $query->where('tipo_aluno', $request->tipo_aluno);
        }

        // Filtro por turma
        if ($request->filled('turma_id')) {
            $query->whereHas('matriculas', function ($q) use ($request) {
                $q->where('turma_id', $request->turma_id)
                  ->where('estado', 'ativa');
            });
        }

        // Filtro por ano letivo
        if ($request->filled('ano_lectivo_id')) {
            $query->whereHas('matriculas', function ($q) use ($request) {
                $q->where('ano_lectivo_id', $request->ano_lectivo_id)
                  ->where('estado', 'ativa');
            });
        }

        $alunos = $query->orderByDesc('id')->paginate(20)->withQueryString();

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