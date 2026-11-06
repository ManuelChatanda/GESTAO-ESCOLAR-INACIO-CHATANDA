<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ConfiguracaoController extends Controller
{
    public function edit()
    {
        $config = Configuracao::first() ?? new Configuracao();
        return view('configuracoes.edit', compact('config'));
    }

    public function update(Request $request)
    {
        $config = Configuracao::first() ?? new Configuracao();

        $request->validate([
            'nome_escola'     => 'required|string|max:255',
            'nif'             => 'nullable|string|max:50',
            'telefone'        => 'nullable|string|max:50',
            'email'           => 'nullable|email|max:255',
            'endereco'        => 'nullable|string|max:255',
            'logo'            => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'data_expiracao'  => 'nullable|date',   // ✅ NOVO: aceita qualquer data
        ]);

        $config->nome_escola    = $request->nome_escola;
        $config->nif            = $request->nif;
        $config->telefone       = $request->telefone;
        $config->email          = $request->email;
        $config->endereco       = $request->endereco;
        $config->data_expiracao = $request->data_expiracao;   // ✅ NOVO

        if ($request->hasFile('logo')) {
            if ($config->logo) Storage::disk('public')->delete($config->logo);
            $config->logo = $request->file('logo')->store('logos', 'public');
        }

        $config->save();

        return back()->with('sucesso', 'Configurações atualizadas com sucesso!');
    }
}