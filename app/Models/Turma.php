<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Turma extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'turno',
        'classe_id',
        'curso_id',
        'ano_lectivo_id',
        'sala_id',
        'capacidade_maxima',
    ];

    public function classe()
    {
        return $this->belongsTo(Classe::class);
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    public function anoLectivo()
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    public function sala()
    {
        return $this->belongsTo(Sala::class);
    }

    public function matriculas()
    {
        return $this->hasMany(Matricula::class);
    }

    public function alunos()
    {
        return $this->hasManyThrough(Aluno::class, Matricula::class);
    }

    /**
     * Disciplinas lecionadas nesta turma (com o professor em pivot.user_id).
     */
    public function disciplinas()
    {
        return $this->belongsToMany(
                Disciplina::class,
                'turma_disciplina_professor',
                'turma_id',       // FK deste lado (Turma)
                'disciplina_id'   // FK do outro lado (Disciplina)
            )
            ->withPivot('user_id')
            ->withTimestamps();
    }

    /**
     * Professores que lecionam nesta turma.
     */
    public function professores()
    {
        return $this->belongsToMany(
                User::class,
                'turma_disciplina_professor',
                'turma_id',       // FK deste lado (Turma)
                'user_id'         // FK do outro lado (User)
            )
            ->withPivot('disciplina_id')
            ->withTimestamps()
            ->distinct();
    }
}