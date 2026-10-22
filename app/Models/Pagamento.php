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
        'data_pagamento',
        'metodo',
        'referencia',
        'numero_recibo',
        'hash_recibo',
        'observacoes',
        'registado_por',
    ];

    protected $casts = [
        'valor_pago' => 'decimal:2',
        'data_pagamento' => 'date',
    ];

    public function mensalidade()
    {
        return $this->belongsTo(Mensalidade::class);
    }

    public function registadoPor()
    {
        return $this->belongsTo(User::class, 'registado_por');
    }
}