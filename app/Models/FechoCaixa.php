<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FechoCaixa extends Model
{
    protected $table = 'fechos_caixa';

    protected $fillable = [
        'user_id',
        'data',
        'sequencia',
        'totais_sistema',
        'dinheiro_inicial',
        'dinheiro_esperado',
        'dinheiro_contado',
        'diferenca',
        'observacao',
        'fechado_em',
        'reaberto_em',
        'reaberto_por',
        'motivo_reabertura',
    ];

    protected $casts = [
        'data' => 'date',
        'totais_sistema' => 'array',
        'dinheiro_inicial' => 'decimal:2',
        'dinheiro_esperado' => 'decimal:2',
        'dinheiro_contado' => 'decimal:2',
        'diferenca' => 'decimal:2',
        'fechado_em' => 'datetime',
        'reaberto_em' => 'datetime',
    ];

    public function utilizador()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reabertoPor()
    {
        return $this->belongsTo(User::class, 'reaberto_por');
    }
}
