<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Configuracao;
use Illuminate\Support\Facades\Auth;

class VerificarLicenca
{
    public function handle(Request $request, Closure $next)
    {
        // Não bloqueia a página de login, renovação ou logout
        if ($request->is('login') || $request->is('renovar-licenca*') || $request->is('logout')) {
            return $next($request);
        }

        // Se a licença expirou, desloga e manda para o login
        if (!Configuracao::licencaAtiva()) {
            Auth::logout();
            return redirect()->route('login')->with('erro_licenca', 'A licença do sistema expirou. Contacte o administrador.');
        }

        return $next($request);
    }
}