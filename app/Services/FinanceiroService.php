<?php

namespace App\Services;

use App\Models\Mensalidade;

class FinanceiroService
{
    public function dividasAbertas()
    {
        return Mensalidade::query()
            ->where('estado', '!=', 'isento')
            ->whereRaw(
                'mensalidades.valor > COALESCE(
                    (SELECT SUM(p.valor_pago) FROM pagamentos p WHERE p.mensalidade_id = mensalidades.id),
                    0
                )'
            );
    }

    public function centimos(string|int|float $valor): int
    {
        return (int) round((float) $valor * 100);
    }

    public function valor(int $centimos): string
    {
        return number_format($centimos / 100, 2, '.', '');
    }

    public function saldoCentimos(string|int|float $valorCobrado, string|int|float $totalPago): int
    {
        return max(0, $this->centimos($valorCobrado) - $this->centimos($totalPago));
    }
}
