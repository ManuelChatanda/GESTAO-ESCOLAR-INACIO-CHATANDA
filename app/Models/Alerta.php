<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alerta extends Model
{
    protected $fillable = [
        'user_id',
        'chave',
        'categoria',
        'titulo',
        'mensagem',
        'referencia_tipo',
        'referencia_id',
        'lida_em',
        'resolvido_em',
    ];

    protected $casts = [
        'lida_em' => 'datetime',
        'resolvido_em' => 'datetime',
    ];

    public function utilizador()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
