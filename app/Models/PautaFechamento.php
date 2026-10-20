<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PautaFechamento extends Model
{
    protected $table = 'pautas_fechamentos';

    protected $fillable = [
        'turma_id',
        'disciplina_id',
        'periodo',
        'bloqueado',
        'bloqueado_por',
    ];

    protected $casts = [
        'bloqueado' => 'boolean',
    ];
}