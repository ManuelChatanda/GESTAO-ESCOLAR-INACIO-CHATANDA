<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use App\Models\DocumentoEmitido;
use Illuminate\Http\Request;

/** Página pública aberta pelo QR: confirma se um documento foi mesmo emitido pela escola. */
class VerificacaoDocumentoController extends Controller
{
    public function __invoke(Request $request, ?string $codigo = null)
    {
        $escrito = $codigo ?? $request->query('codigo');
        $escrito = is_string($escrito) ? $escrito : '';
        $limpo = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $escrito));
        $documento = strlen($limpo) === 12 ? DocumentoEmitido::where('codigo', $limpo)->first() : null;

        return response()
            ->view('documentos-escolares.verificar', [
                'escola' => Configuracao::first(),
                'procurado' => $escrito !== '',
                'documento' => $documento,
            ], $escrito !== '' && ! $documento ? 404 : 200)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }
}
