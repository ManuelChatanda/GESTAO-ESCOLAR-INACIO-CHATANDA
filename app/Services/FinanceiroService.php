<?php

namespace App\Services;

use App\Models\AberturaCaixa;
use App\Models\FechoCaixa;
use App\Models\Mensalidade;
use App\Models\User;
use Illuminate\Validation\ValidationException;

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

    public function diaFechado(User $utilizador, string $data): bool
    {
        return FechoCaixa::where('user_id', $utilizador->id)
            ->whereDate('data', $data)
            ->whereNull('reaberto_em')
            ->exists();
    }

    public function garantirDiaAberto(
        User $utilizador,
        string $data,
        string $campo = 'data_pagamento',
        ?string $metodo = null
    ): void {
        if ($this->diaFechado($utilizador, $data)) {
            throw ValidationException::withMessages([
                $campo => 'O seu caixa está fechado nesta data. Solicite uma reabertura autorizada.',
            ]);
        }

        if ($metodo !== 'dinheiro' || $data !== today()->toDateString()) {
            return;
        }

        if (! AberturaCaixa::where('user_id', $utilizador->id)->whereDate('data', $data)->exists()) {
            throw ValidationException::withMessages([
                $campo => 'Registe a abertura do caixa antes de lançar movimentos em dinheiro.',
            ]);
        }
    }
}
