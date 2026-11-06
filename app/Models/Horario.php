<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Horario extends Model
{
    protected $fillable = [
        'turma_id',
        'disciplina_id',
        'user_id',
        'sala_id',
        'dia_semana',
        'hora_inicio',
        'hora_fim',
    ];

    public function turma()
    {
        return $this->belongsTo(Turma::class);
    }

    public function disciplina()
    {
        return $this->belongsTo(Disciplina::class);
    }

    public function professor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }
}
