<?php

namespace App\Http\Controllers;

use App\Models\Sala;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalaController extends Controller
{
    public function index(Request $request)
    {
        $query = Sala::withCount('turmas');

        if ($request->filled('pesquisa')) {
            $termo = $request->string('pesquisa');
            $query->where(fn ($salas) => $salas
                ->where('codigo', 'like', "%{$termo}%")
                ->orWhere('bloco', 'like', "%{$termo}%"));
        }

        if ($request->filled('estado')) {
            $query->where('ativo', $request->input('estado') === 'ativo');
        }

        $salas = $query->orderBy('codigo')->paginate(20)->withQueryString();

        return view('salas.index', compact('salas'));
    }

    public function create()
    {
        return view('salas.create');
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:30', 'unique:salas,codigo'],
            'bloco' => ['nullable', 'string', 'max:80'],
            'capacidade' => ['required', 'integer', 'between:1,500'],
            'ativo' => ['sometimes', 'boolean'],
        ]);
        $dados['ativo'] = $request->boolean('ativo', true);

        Sala::create($dados);

        return redirect()->route('salas.index')->with('sucesso', 'Sala cadastrada com sucesso.');
    }

    public function edit(Sala $sala)
    {
        $sala->loadCount('turmas');

        return view('salas.edit', compact('sala'));
    }

    public function update(Request $request, Sala $sala)
    {
        $dados = $request->validate([
            'codigo' => ['required', 'string', 'max:30', Rule::unique('salas', 'codigo')->ignore($sala->id)],
            'bloco' => ['nullable', 'string', 'max:80'],
            'capacidade' => ['required', 'integer', 'between:1,500'],
            'ativo' => ['sometimes', 'boolean'],
        ]);
        $dados['ativo'] = $request->boolean('ativo');

        if ((int) $dados['capacidade'] < (int) $sala->turmas()->max('capacidade_maxima')) {
            return back()->withInput()->withErrors([
                'capacidade' => 'A capacidade da sala não pode ser menor que a capacidade definida numa turma associada.',
            ]);
        }

        $sala->update($dados);

        return redirect()->route('salas.index')->with('sucesso', 'Sala atualizada com sucesso.');
    }

    public function destroy(Sala $sala)
    {
        if ($sala->turmas()->exists()) {
            return back()->withErrors([
                'erro' => 'Esta sala está associada a uma ou mais turmas. Inative-a em vez de eliminar.',
            ]);
        }

        $sala->delete();

        return redirect()->route('salas.index')->with('sucesso', 'Sala eliminada com sucesso.');
    }

    public function toggleAtivo(Sala $sala)
    {
        $sala->update(['ativo' => ! $sala->ativo]);

        return back()->with('sucesso', $sala->ativo ? 'Sala ativada.' : 'Sala inativada.');
    }
}