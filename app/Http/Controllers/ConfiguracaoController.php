<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use App\Models\Curso;
use App\Models\NivelEnsino;
use App\Services\Modelos\ImagemDocumento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConfiguracaoController extends Controller
{
    public function edit()
    {
        $config = Configuracao::first() ?? new Configuracao();

        return view('configuracoes.edit', [
            'config' => $config,
            'planos' => [
                'niveis' => NivelEnsino::orderBy('ordem')->orderBy('id')->get(),
                'cursos' => Curso::orderBy('nome')->get(),
            ],
        ]);
    }

    public function update(Request $request, ImagemDocumento $imagens)
    {
        $config = Configuracao::first() ?? new Configuracao();

        $request->validate([
            'nome_escola'     => 'required|string|max:255',
            'nif'             => 'nullable|string|max:50',
            'telefone'        => 'nullable|string|max:50',
            'email'           => 'nullable|email|max:255',
            'endereco'        => 'nullable|string|max:255',
            'governo_provincial' => 'nullable|string|max:255',
            'decreto_criacao' => 'nullable|string|max:255',
            'nome_director'   => 'nullable|string|max:255',
            'nome_subdirector' => 'nullable|string|max:255',
            'regra_recurso'   => 'nullable|boolean',
            'regra_transicao_condicional' => 'nullable|boolean',
            'regra_faltas'    => 'nullable|boolean',
            'logo'            => 'nullable|image|mimes:jpeg,png,jpg|max:'.ImagemDocumento::limiteKb(),
            'data_expiracao'  => 'nullable|date',   // ✅ NOVO: aceita qualquer data
            'planos.niveis' => 'nullable|array',
            'planos.cursos' => 'nullable|array',
            'planos.*.*.decreto_plano_estudos' => 'nullable|string|max:255',
            'planos.*.*.nivel_qnq' => 'nullable|string|max:60',
        ], [
            'planos.*.*.decreto_plano_estudos.*' => 'O diploma do plano de estudos pode ter até 255 caracteres.',
            'planos.*.*.nivel_qnq.*' => 'O nível do QNQ pode ter até 60 caracteres.',
        ]);

        $config->nome_escola    = $request->nome_escola;
        $config->nif            = $request->nif;
        $config->telefone       = $request->telefone;
        $config->email          = $request->email;
        $config->endereco       = $request->endereco;
        $config->data_expiracao = $request->data_expiracao;   // ✅ NOVO

        $config->decreto_criacao  = $request->decreto_criacao;
        $config->nome_director    = $request->nome_director;
        $config->nome_subdirector = $request->nome_subdirector;

        if ($request->filled('governo_provincial')) {
            $config->governo_provincial = $request->governo_provincial;
        }
        foreach (['regra_recurso', 'regra_transicao_condicional', 'regra_faltas'] as $regra) {
            $config->$regra = $request->boolean($regra);
        }

        if ($request->hasFile('logo')) {
            // 2400 px chegam para imprimir a 20 cm de largura; mais do que isso só tornava os PDFs lentos.
            $novo = 'logos/'.$imagens->guardar($request->file('logo')->getRealPath(), Storage::disk('public')->path('logos'), 2400);
            if ($config->logo) Storage::disk('public')->delete($config->logo);
            $config->logo = $novo;
        }

        DB::transaction(function () use ($config, $request) {
            $config->save();
            foreach (['niveis' => NivelEnsino::class, 'cursos' => Curso::class] as $grupo => $classe) {
                $linhas = $request->input("planos.{$grupo}") ?? [];
                foreach ($classe::whereIn('id', array_keys($linhas))->get() as $registo) {
                    $registo->update([
                        'decreto_plano_estudos' => $linhas[$registo->id]['decreto_plano_estudos'] ?? null,
                        'nivel_qnq' => $linhas[$registo->id]['nivel_qnq'] ?? null,
                    ]);
                }
            }
        });

        return back()->with('sucesso', 'Configurações atualizadas com sucesso!');
    }
}