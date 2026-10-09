<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCursoRequest;
use App\Models\Curso;
use Illuminate\Http\Request;

class CursoController extends Controller
{
    public function index(Request $request)
    {
        $query = Curso::query();

        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;
            $query->where(function ($q) use ($termo) {
                $q->where('nome', 'like', "%{$termo}%")
                  ->orWhere('codigo', 'like', "%{$termo}%");
            });
        }

        $cursos = $query->orderBy('nome')->paginate(15);

        return view('cursos.index', compact('cursos'));
    }

    public function create()
    {
        return view('cursos.create');
    }

    public function store(StoreCursoRequest $request)
    {
        $dados = $request->validated();

        $curso = Curso::create($dados);

        return redirect()
            ->route('cursos.create')
            ->with('sucesso', "Curso '{$curso->nome}' criado com sucesso!")
            ->with('ultimo_curso', $curso);
    }

    public function show(Curso $curso)
    {
        $curso->load(['turmas.classe', 'disciplinas']);

        return view('cursos.show', compact('curso'));
    }

    public function edit(Curso $curso)
    {
        return view('cursos.edit', compact('curso'));
    }

    public function update(StoreCursoRequest $request, Curso $curso)
    {
        $curso->update($request->validated());

        return redirect()
            ->route('cursos.index')
            ->with('sucesso', 'Curso atualizado com sucesso!');
    }

    public function destroy(Curso $curso)
    {
        // Verificar se tem turmas associadas
        if ($curso->turmas()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar um curso com turmas associadas.',
            ]);
        }

        // Verificar se tem disciplinas associadas
        if ($curso->disciplinas()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar um curso com disciplinas associadas.',
            ]);
        }

        $curso->delete();

        return redirect()
            ->route('cursos.index')
            ->with('sucesso', 'Curso eliminado com sucesso!');
    }
}