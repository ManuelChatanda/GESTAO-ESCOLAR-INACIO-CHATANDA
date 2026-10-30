<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Disciplina extends Model
{
    use HasFactory;

    protected $fillable = ['nome', 'codigo', 'classe_id', 'curso_id'];

    public function classe()
    {
        return $this->belongsTo(Classe::class);
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    /**
     * Turmas onde esta disciplina é lecionada.
     */
    public function turmas()
    {
        return $this->belongsToMany(
                Turma::class,
                'turma_disciplina_professor',
                'disciplina_id',   // FK deste lado (Disciplina)
                'turma_id'         // FK do outro lado (Turma)
            )
            ->withPivot('user_id')
            ->withTimestamps();
    }

    /**
     * Professores que lecionam esta disciplina (em qualquer turma).
     */
    public function professores()
    {
        return $this->belongsToMany(
                User::class,
                'turma_disciplina_professor',
                'disciplina_id',   // FK deste lado (Disciplina)
                'user_id'          // FK do outro lado (User)
            )
            ->withPivot('turma_id')
            ->withTimestamps()
            ->distinct();
    }

    public function notas()
    {
        return $this->hasMany(Nota::class);
    }

    public function presencas()
    {
        return $this->hasMany(Presenca::class);
    }
}