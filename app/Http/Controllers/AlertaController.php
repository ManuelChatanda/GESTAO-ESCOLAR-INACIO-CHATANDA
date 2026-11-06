<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use Illuminate\Http\Request;

class AlertaController extends Controller
{
    public function index(Request $request)
    {
        $alertas = Alerta::where('user_id', $request->user()->id)
            ->whereNull('resolvido_em')
            ->latest()
            ->paginate(25);

        return view('alertas.index', compact('alertas'));
    }

    public function marcarComoLido(Request $request, Alerta $alerta)
    {
        abort_unless($alerta->user_id === $request->user()->id, 404);
        $alerta->update(['lida_em' => now()]);

        return back()->with('sucesso', 'Alerta marcado como lido.');
    }
}
