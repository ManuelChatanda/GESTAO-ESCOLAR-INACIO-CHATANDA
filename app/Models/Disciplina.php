<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Disciplina extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'codigo',
        'classe_id',
        'curso_id',
    ];

    public function classe()
    {
        return $this->belongsTo(Classe::class);
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class);
    }

    public function turmas()
    {
        return $this->belongsToMany(Turma::class, 'turma_disciplina_professor')
                    ->withPivot('user_id')
                    ->withTimestamps();
    }

    public function professores()
    {
        return $this->belongsToMany(User::class, 'turma_disciplina_professor')
                    ->withPivot('turma_id')
                    ->withTimestamps();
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