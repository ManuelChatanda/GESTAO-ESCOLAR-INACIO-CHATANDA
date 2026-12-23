<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class GarantirUtilizadorAtivo
{
    /**
     * Termina a sessão de quem foi inativado depois de entrar.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::user()?->ativo === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Esta conta está inativa. Contacte a administração da escola.',
            ]);
        }

        return $next($request);
    }
}
