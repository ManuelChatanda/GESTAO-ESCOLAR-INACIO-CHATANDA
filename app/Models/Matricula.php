<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matricula extends Model
{
    use HasFactory;

    protected $fillable = [
        'aluno_id',
        'turma_id',
        'ano_lectivo_id',
        'data_matricula',
        'estado',
    ];

    protected $casts = [
        'data_matricula' => 'date',
    ];

    public function aluno()
    {
        return $this->belongsTo(Aluno::class);
    }

    public function turma()
    {
        return $this->belongsTo(Turma::class);
    }

    public function anoLectivo()
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    public function notas()
    {
        return $this->hasMany(Nota::class);
    }

    public function presencas()
    {
        return $this->hasMany(Presenca::class);
    }

    public function mensalidades()
    {
        return $this->hasMany(Mensalidade::class);
    }
}