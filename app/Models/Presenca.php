<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Presenca extends Model
{
    use HasFactory;

    protected $fillable = [
        'matricula_id',
        'disciplina_id',
        'data',
        'estado',
        'observacao',
        'marcado_por',
    ];

    protected $casts = [
        'data' => 'date',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function disciplina()
    {
        return $this->belongsTo(Disciplina::class);
    }

    public function marcadoPor()
    {
        return $this->belongsTo(User::class, 'marcado_por');
    }
}