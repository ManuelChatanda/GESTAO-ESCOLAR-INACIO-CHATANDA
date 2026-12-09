<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AberturaCaixa extends Model
{
    protected $table = 'aberturas_caixa';

    protected $fillable = [
        'user_id',
        'data',
        'dinheiro_inicial',
        'observacao',
        'aberta_em',
    ];

    protected $casts = [
        'data' => 'date',
        'dinheiro_inicial' => 'decimal:2',
        'aberta_em' => 'datetime',
    ];

    public function utilizador()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
