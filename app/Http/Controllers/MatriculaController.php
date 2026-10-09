<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMatriculaRequest;
use App\Models\Aluno;
use App\Models\AnoLectivo;
use App\Models\Matricula;
use App\Models\Turma;
use Illuminate\Http\Request;

class MatriculaController extends Controller
{
    /**
     * Formulário de matrícula
     * Aceita ?aluno_id=X ou /matriculas/create/{aluno}
     */
    public function create(Request $request, ?Aluno $aluno = null)
    {
        $alunoId = $aluno?->id ?? $request->aluno_id;
        $turmaId = $request->query('turma_id');

        $alunos = Aluno::where('estado', 'ativo')
            ->orderBy('nome_completo')
            ->get();

        $turmas = Turma::with(['classe', 'anoLectivo'])
            ->orderBy('nome')
            ->get();

        $anosLectivos = AnoLectivo::orderByDesc('designacao')->get();
        $turmaSelecionada = $turmas->firstWhere('id', $turmaId);
        $anoLectivoId = $turmaSelecionada?->ano_lectivo_id
            ?? $anosLectivos->firstWhere('ativo', true)?->id;

        return view('matriculas.create', compact(
            'alunoId',
            'turmaId',
            'anoLectivoId',
            'alunos',
            'turmas',
            'anosLectivos'
        ));
    }

    /**
     * Gravar nova matrícula
     * Aplica R1, R2 (via Request) e R3 (trocar turma)
     */
    public function store(StoreMatriculaRequest $request)
    {
        $dados = $request->validated();
        $dados['estado'] = 'ativa';

        $matricula = Matricula::updateOrCreate(
            [
                'aluno_id' => $dados['aluno_id'],
                'ano_lectivo_id' => $dados['ano_lectivo_id'],
            ],
            $dados
        );
        $aluno = $matricula->aluno;
        $turma = $matricula->turma;

        return redirect()
            ->route('turmas.show', $turma)
            ->with('sucesso', "Aluno '{$aluno->nome_completo}' matriculado na turma '{$turma->nome}' com sucesso!");
    }

    /**
     * Cancelar matrícula (não apaga)
     */
    public function destroy(Matricula $matricula)
    {
        $matricula->update(['estado' => 'cancelada']);

        return redirect()
            ->back()
            ->with('sucesso', 'Matrícula cancelada com sucesso.');
    }
}