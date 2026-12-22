<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnoLectivo extends Model
{
    use HasFactory;

    protected $table = 'ano_lectivos';

    protected $fillable = [
        'designacao',
        'data_inicio',
        'inicio_2_trimestre',
        'inicio_3_trimestre',
        'data_fim',
        'ativo',
    ];

    protected $casts = [
        'data_inicio' => 'date',
        'inicio_2_trimestre' => 'date',
        'inicio_3_trimestre' => 'date',
        'data_fim' => 'date',
        'ativo' => 'boolean',
    ];

    public function turmas()
    {
        return $this->hasMany(Turma::class);
    }

    public function matriculas()
    {
        return $this->hasMany(Matricula::class);
    }

    public function notas()
    {
        return $this->hasMany(Nota::class);
    }
}