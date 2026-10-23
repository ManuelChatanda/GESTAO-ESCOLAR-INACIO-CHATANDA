<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Turma extends Model
{
    use HasFactory;

    protected $fillable = [
        'nome',
        'turno',        // ✅ ADICIONADO AQUI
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

    public function disciplinas()
    {
        return $this->belongsToMany(Disciplina::class, 'turma_disciplina_professor')
                    ->withPivot('user_id')
                    ->withTimestamps();
    }

    public function professores()
    {
        return $this->belongsToMany(User::class, 'turma_disciplina_professor')
                    ->withPivot('disciplina_id')
                    ->withTimestamps();
    }
}