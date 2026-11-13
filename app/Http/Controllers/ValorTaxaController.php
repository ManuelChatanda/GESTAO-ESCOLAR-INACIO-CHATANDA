<?php

namespace App\Http\Controllers;

use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\ValorTaxaPorClasse;
use Illuminate\Http\Request;

class ValorTaxaController extends Controller
{
    public function index()
    {
        $anoActivo = AnoLectivo::where('ativo', true)->firstOrFail();
        $classes = Classe::orderBy('ordem')->get();

        $tipos = [
            // ─── Matrícula e Inscrição ───
            'matricula_novo'        => 'Matrícula (Novo)',
            'matricula_transferido' => 'Matrícula (Transf.)',
            'inscricao'             => 'Inscrição',
            'renovacao'             => 'Renovação',

            // ─── Mensalidade ───
            'propina'               => 'Propina',

            // ─── Documentos Escolares (PAGOS) ───
            'declaracao_notas'      => 'Declaração (com notas)',
            'declaracao_simples'    => 'Declaração (sem notas)',
            'certificado'           => 'Certificado',
            'historico'             => 'Histórico Escolar',
            'boletim'               => 'Boletim de notas',          // ✅ NOVO

            // ─── Materiais e Serviços ───
            'cartao_estudante'      => 'Cartão de estudante',
            'transporte'            => 'Transporte',
            'uniforme'              => 'Uniforme',
        ];

        $valores = ValorTaxaPorClasse::where('ano_lectivo_id', $anoActivo->id)
            ->get()
            ->keyBy(fn($v) => "{$v->classe_id}_{$v->tipo}");

        return view('valores.index', compact('anoActivo', 'classes', 'tipos', 'valores'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'valores' => ['required', 'array'],
            'valores.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $anoActivo = AnoLectivo::where('ativo', true)->firstOrFail();
        $atualizados = 0;

        foreach ($request->input('valores', []) as $key => $valor) {
            if ($valor === null || $valor === '') continue;

            [$classeId, $tipo] = explode('_', $key, 2);

            ValorTaxaPorClasse::updateOrCreate(
                [
                    'tipo' => $tipo,
                    'classe_id' => $classeId,
                    'ano_lectivo_id' => $anoActivo->id,
                ],
                ['valor' => $valor]
            );

            $atualizados++;
        }

        return redirect()
            ->route('valores.index')
            ->with('sucesso', "✅ {$atualizados} valor(es) atualizado(s) com sucesso!");
    }
}