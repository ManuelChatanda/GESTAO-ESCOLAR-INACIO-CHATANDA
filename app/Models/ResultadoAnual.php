<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultadoAnual extends Model
{
    protected $table = 'resultados_anuais';

    protected $fillable = [
        'matricula_id',
        'resultado',
        'classe_seguinte_id',
        'observacao',
        'confirmado',
        'decidido_por',
        'decidido_em',
    ];

    protected $casts = [
        'confirmado' => 'boolean',
        'decidido_em' => 'datetime',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function classeSeguinte()
    {
        return $this->belongsTo(Classe::class, 'classe_seguinte_id');
    }

    public function decididoPor()
    {
        return $this->belongsTo(User::class, 'decidido_por');
    }
}