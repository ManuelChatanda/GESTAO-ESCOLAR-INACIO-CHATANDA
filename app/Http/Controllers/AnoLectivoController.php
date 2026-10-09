<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnoLectivoRequest;
use App\Models\AnoLectivo;
use Illuminate\Http\Request;

class AnoLectivoController extends Controller
{
    public function index()
    {
        $anosLectivos = AnoLectivo::withCount(['turmas', 'matriculas'])
            ->orderByDesc('designacao')
            ->paginate(15);

        return view('ano_lectivos.index', compact('anosLectivos'));
    }

    public function create()
    {
        return view('ano_lectivos.create');
    }

    public function store(StoreAnoLectivoRequest $request)
    {
        $dados = $request->validated();

        // Se este vai ser o ativo, desativar os outros
        if (!empty($dados['ativo']) && $dados['ativo']) {
            AnoLectivo::where('ativo', true)->update(['ativo' => false]);
        }

        $anoLectivo = AnoLectivo::create($dados);

        return redirect()
            ->route('ano_lectivos.create')
            ->with('sucesso', "Ano Lectivo '{$anoLectivo->designacao}' criado com sucesso!")
            ->with('ultimo_ano', $anoLectivo);
    }

    public function edit(AnoLectivo $anoLectivo)
    {
        return view('ano_lectivos.edit', compact('anoLectivo'));
    }

    public function update(StoreAnoLectivoRequest $request, AnoLectivo $anoLectivo)
    {
        $dados = $request->validated();

        // Se este vai ser o ativo, desativar os outros
        if (!empty($dados['ativo']) && $dados['ativo']) {
            AnoLectivo::where('id', '!=', $anoLectivo->id)
                ->where('ativo', true)
                ->update(['ativo' => false]);
        }

        $anoLectivo->update($dados);

        return redirect()
            ->route('ano_lectivos.index')
            ->with('sucesso', 'Ano Lectivo atualizado com sucesso!');
    }

    public function destroy(AnoLectivo $anoLectivo)
    {
        // Verificar se tem turmas
        if ($anoLectivo->turmas()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar um ano lectivo que tem turmas associadas.',
            ]);
        }

        // Verificar se tem matrículas
        if ($anoLectivo->matriculas()->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar um ano lectivo que tem matrículas associadas.',
            ]);
        }

        $anoLectivo->delete();

        return redirect()
            ->route('ano_lectivos.index')
            ->with('sucesso', 'Ano Lectivo eliminado com sucesso!');
    }

    /**
     * Ativar/Inativar ano lectivo
     */
    public function toggleAtivo(AnoLectivo $anoLectivo)
    {
        $novoEstado = !$anoLectivo->ativo;

        // Se está a ativar, desativar os outros
        if ($novoEstado) {
            AnoLectivo::where('id', '!=', $anoLectivo->id)
                ->where('ativo', true)
                ->update(['ativo' => false]);
        }

        $anoLectivo->update(['ativo' => $novoEstado]);

        $estado = $novoEstado ? 'ativado' : 'inativado';

        return redirect()
            ->back()
            ->with('sucesso', "Ano Lectivo '{$anoLectivo->designacao}' {$estado} com sucesso!");
    }
}