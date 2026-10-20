<?php

namespace App\Providers;

use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Nota;
use App\Models\Pagamento;
use App\Models\ResultadoAnual;
use App\Models\TransferenciaMatricula;
use App\Observers\AuditoriaObserver;
use Illuminate\Support\ServiceProvider;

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
        foreach ([Nota::class, Matricula::class, Mensalidade::class, Pagamento::class, TransferenciaMatricula::class, ResultadoAnual::class] as $model) {
            $model::observe(AuditoriaObserver::class);
        }
    }
}
