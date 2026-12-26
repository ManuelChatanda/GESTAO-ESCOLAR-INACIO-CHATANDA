<?php

namespace App\Providers;

use App\Models\AberturaCaixa;
use App\Models\Alerta;
use App\Models\Despesa;
use App\Models\FechoCaixa;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Nota;
use App\Models\Pagamento;
use App\Models\ResultadoAnual;
use App\Models\TransferenciaMatricula;
use App\Observers\AuditoriaObserver;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Nota::class, Matricula::class, Mensalidade::class, Pagamento::class, Despesa::class, AberturaCaixa::class, FechoCaixa::class, TransferenciaMatricula::class, ResultadoAnual::class, \App\Models\ModeloDocumento::class] as $model) {
            $model::observe(AuditoriaObserver::class);
        }

        View::composer('layouts.app', function ($view) {
            $utilizador = auth()->user();
            $view->with(
                'alertasNaoLidos',
                $utilizador?->alertas()->whereNull('lida_em')->whereNull('resolvido_em')->count() ?? 0
            );
        });
    }
}
