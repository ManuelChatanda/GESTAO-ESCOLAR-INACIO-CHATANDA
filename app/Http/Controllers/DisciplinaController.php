<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDisciplinaRequest;
use App\Models\Classe;
use App\Models\Curso;
use App\Models\Disciplina;
use Illuminate\Http\Request;

class DisciplinaController extends Controller
{
    public function index(Request $request)
    {
        $query = Disciplina::with(['classe', 'curso']);

        // Filtro por classe
        if ($request->filled('classe_id')) {
            $query->where('classe_id', $request->classe_id);
        }

        // Filtro por curso
        if ($request->filled('curso_id')) {
            $query->where('curso_id', $request->curso_id);
        }

        // Pesquisa por nome ou código
        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;
            $query->where(function ($q) use ($termo) {
                $q->where('nome', 'like', "%{$termo}%")
                  ->orWhere('codigo', 'like', "%{$termo}%");
            });
        }

        $disciplinas = $query->orderBy('nome')->paginate(20);

        // Para os filtros
        $classes = Classe::orderBy('ordem')->get();
        $cursos  = Curso::orderBy('nome')->get();

        return view('disciplinas.index', compact('disciplinas', 'classes', 'cursos'));
    }

    public function create()
    {
        $classes = Classe::orderBy('ordem')->get();
        $cursos  = Curso::where('ativo', true)->orderBy('nome')->get();

        return view('disciplinas.create', compact('classes', 'cursos'));
    }

    public function store(StoreDisciplinaRequest $request)
    {
        $dados = $request->validated();
        $disciplina = Disciplina::create($dados);

        return redirect()
            ->route('disciplinas.create')
            ->with('sucesso', "Disciplina '{$disciplina->nome}' criada com sucesso!")
            ->with('ultima_disciplina', $disciplina);
    }

    public function show(Disciplina $disciplina)
    {
        $disciplina->load(['classe', 'curso', 'turmas.classe']);

        return view('disciplinas.show', compact('disciplina'));
    }

    public function edit(Disciplina $disciplina)
    {
        $classes = Classe::orderBy('ordem')->get();
        $cursos  = Curso::where('ativo', true)->orderBy('nome')->get();

        return view('disciplinas.edit', compact('disciplina', 'classes', 'cursos'));
    }

    public function update(StoreDisciplinaRequest $request, Disciplina $disciplina)
    {
        $dados = $request->validated();
        if (! isset($dados['tem_exame'])) {
            unset($dados['tem_exame']);
        }
        $disciplina->update($dados);

        return redirect()
            ->route('disciplinas.index')
            ->with('sucesso', 'Disciplina atualizada com sucesso!');
    }

    public function destroy(Disciplina $disciplina)
    {
        // Verificar se tem turmas associadas
        if ($disciplina->turmas()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar uma disciplina associada a turmas.',
            ]);
        }

        // Verificar se tem notas
        if ($disciplina->notas()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar uma disciplina com notas lançadas.',
            ]);
        }

        $disciplina->delete();

        return redirect()
            ->route('disciplinas.index')
            ->with('sucesso', 'Disciplina eliminada com sucesso!');
    }
}