<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckPerfil
{
    /**
     * Verifica se o utilizador autenticado tem um dos perfis permitidos.
     *
     * Uso nas rotas:
     *   ->middleware('perfil:admin')
     *   ->middleware('perfil:admin,direcao')
     */
    public function handle(Request $request, Closure $next, string ...$perfis): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $perfilAtual = Auth::user()->perfil;

        if (!in_array($perfilAtual, $perfis)) {
            abort(403, 'Não tens permissão para aceder a esta área.');
        }

        return $next($request);
    }
}