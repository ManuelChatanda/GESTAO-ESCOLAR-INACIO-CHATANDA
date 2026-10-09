<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNivelEnsinoRequest;
use App\Models\NivelEnsino;
use Illuminate\Http\Request;

class NivelEnsinoController extends Controller
{
    public function index()
    {
        $niveis = NivelEnsino::withCount('classes')
            ->orderBy('ordem')
            ->paginate(15);

        return view('niveis.index', compact('niveis'));
    }

    public function create()
    {
        return view('niveis.create');
    }

    public function store(StoreNivelEnsinoRequest $request)
    {
        $nivel = NivelEnsino::create($request->validated());

        return redirect()
            ->route('niveis.create')
            ->with('sucesso', "Nível '{$nivel->nome}' criado com sucesso!")
            ->with('ultimo_nivel', $nivel);
    }

    public function edit(NivelEnsino $nivel)
    {
        return view('niveis.edit', compact('nivel'));
    }

    public function update(StoreNivelEnsinoRequest $request, NivelEnsino $nivel)
    {
        $nivel->update($request->validated());

        return redirect()
            ->route('niveis.index')
            ->with('sucesso', 'Nível atualizado com sucesso!');
    }

    public function destroy(NivelEnsino $nivel)
    {
        // Verificar se tem classes associadas
        if ($nivel->classes()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar um nível que tem classes associadas. Remove as classes primeiro.',
            ]);
        }

        $nivel->delete();

        return redirect()
            ->route('niveis.index')
            ->with('sucesso', 'Nível eliminado com sucesso!');
    }
}