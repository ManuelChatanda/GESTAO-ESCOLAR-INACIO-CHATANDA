<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAlunoRequest;
use App\Models\Aluno;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AlunoController extends Controller
{
    // Listagem + pesquisa (RF07)
    public function index(Request $request)
    {
        $query = Aluno::query();

        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;
            $query->where(function ($q) use ($termo) {
                $q->where('nome_completo', 'like', "%{$termo}%")
                  ->orWhere('numero_matricula', 'like', "%{$termo}%")
                  ->orWhere('numero_bi', 'like', "%{$termo}%");
            });
        }

    $alunos = $query->orderBy('id', 'desc')->paginate(15);

        return view('alunos.index', compact('alunos'));
    }

    // Formulário de criação
    public function create()
    {
        return view('alunos.create');
    }

    // Gravar novo aluno (RF01, RF06)
   // Gravar novo aluno (RF01, RF06)
public function store(StoreAlunoRequest $request)
{
    $dados = $request->validated();

    // Gerar número de matrícula único (RF06)
    $dados['numero_matricula'] = $this->gerarNumeroMatricula();
    $dados['estado'] = 'ativo';
    $dados['created_by'] = Auth::id();

    $aluno = Aluno::create($dados);

    // ⭐ MUDANÇA: volta para o create, não para o index
    return redirect()
        ->route('alunos.create')
        ->with('sucesso', "Aluno '{$aluno->nome_completo}' matriculado com sucesso! Nº: {$aluno->numero_matricula}")
        ->with('ultimo_aluno', $aluno);
}

    // Ver ficha do aluno (RF04)
    public function show(Aluno $aluno)
    {
        $aluno->load(['matriculas.turma.classe', 'matriculas.anoLectivo']);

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