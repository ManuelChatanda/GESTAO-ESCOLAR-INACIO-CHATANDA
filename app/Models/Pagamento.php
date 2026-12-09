<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pagamento extends Model
{
    use HasFactory;

    protected $fillable = [
        'mensalidade_id',
        'valor_pago',
        'tipo_movimento',
        'estorno_de_id',
        'motivo_estorno',
        'data_pagamento',
        'metodo',
        'referencia',
        'numero_recibo',
        'hash_recibo',
        'observacoes',
        'registado_por',
        'reconciliado_em',
        'reconciliado_por',
        'referencia_reconciliacao',
        'observacao_reconciliacao',
    ];

    protected $casts = [
        'valor_pago' => 'decimal:2',
        'data_pagamento' => 'date',
        'reconciliado_em' => 'datetime',
    ];

    public function mensalidade()
    {
        return $this->belongsTo(Mensalidade::class);
    }

    public function registadoPor()
    {
        return $this->belongsTo(User::class, 'registado_por');
    }

    public function estornoDe()
    {
        return $this->belongsTo(self::class, 'estorno_de_id');
    }

    public function estornos()
    {
        return $this->hasMany(self::class, 'estorno_de_id');
    }

    public function reconciliadoPor()
    {
        return $this->belongsTo(User::class, 'reconciliado_por');
    }

    public function isEstorno(): bool
    {
        return $this->tipo_movimento === 'estorno';
    }
}