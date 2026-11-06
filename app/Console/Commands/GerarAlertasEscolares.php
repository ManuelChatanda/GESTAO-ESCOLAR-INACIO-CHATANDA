<?php

namespace App\Console\Commands;

use App\Services\GeradorAlertasEscolares;
use Illuminate\Console\Command;

class GerarAlertasEscolares extends Command
{
    protected $signature = 'school:alerts';

    protected $description = 'Gera alertas internos de cobranças, renovações e resultados pendentes';

    public function handle(GeradorAlertasEscolares $gerador): int
    {
        $totais = $gerador->gerar();
        $this->info(sprintf(
            'Alertas actualizados: %d mensalidades, %d renovações e %d resultados.',
            $totais['mensalidades'],
            $totais['renovacoes'],
            $totais['resultados']
        ));

        return self::SUCCESS;
    }
}
