<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClasseRequest;
use App\Models\Classe;
use App\Models\NivelEnsino;
use Illuminate\Http\Request;

class ClasseController extends Controller
{
    public function index(Request $request)
    {
        $query = Classe::with('nivelEnsino')->withCount('turmas');

        // Filtro por nível
        if ($request->filled('nivel_ensino_id')) {
            $query->where('nivel_ensino_id', $request->nivel_ensino_id);
        }

        // Pesquisa
        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;
            $query->where('nome', 'like', "%{$termo}%");
        }

        $classes = $query->orderBy('ordem')->paginate(20);
        $niveis = NivelEnsino::orderBy('ordem')->get();

        return view('classes.index', compact('classes', 'niveis'));
    }

    public function create()
    {
        $niveis = NivelEnsino::orderBy('ordem')->get();

        return view('classes.create', compact('niveis'));
    }

    public function store(StoreClasseRequest $request)
    {
        $classe = Classe::create($request->validated());

        return redirect()
            ->route('classes.create')
            ->with('sucesso', "Classe '{$classe->nome}' criada com sucesso!")
            ->with('ultima_classe', $classe);
    }

    public function edit(Classe $classe)
    {
        $niveis = NivelEnsino::orderBy('ordem')->get();

        return view('classes.edit', compact('classe', 'niveis'));
    }

    public function update(StoreClasseRequest $request, Classe $classe)
    {
        $classe->update($request->validated());

        return redirect()
            ->route('classes.index')
            ->with('sucesso', 'Classe atualizada com sucesso!');
    }

    public function destroy(Classe $classe)
    {
        // Verificar se tem turmas associadas
        if ($classe->turmas()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar uma classe que tem turmas associadas.',
            ]);
        }

        $classe->delete();

        return redirect()
            ->route('classes.index')
            ->with('sucesso', 'Classe eliminada com sucesso!');
    }
}