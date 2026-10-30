<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'perfil',
        'ativo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'ativo' => 'boolean',
    ];

    /**
     * Turmas onde este utilizador leciona alguma disciplina.
     * FK deste lado: user_id | FK do outro lado: turma_id
     */
    public function turmas()
    {
        return $this->belongsToMany(
                Turma::class,
                'turma_disciplina_professor',
                'user_id',      // FK da pivô que aponta para users
                'turma_id'      // FK da pivô que aponta para turmas
            )
            ->withPivot('disciplina_id')
            ->withTimestamps()
            ->distinct();
    }

    /**
     * Disciplinas que este utilizador leciona (em qualquer turma).
     * FK deste lado: user_id | FK do outro lado: disciplina_id
     */
    public function disciplinas()
    {
        return $this->belongsToMany(
                Disciplina::class,
                'turma_disciplina_professor',
                'user_id',        // FK da pivô que aponta para users
                'disciplina_id'   // FK da pivô que aponta para disciplinas
            )
            ->withPivot('turma_id')
            ->withTimestamps()
            ->distinct();
    }

    public function isAdmin(): bool
    {
        return $this->perfil === 'admin';
    }

    public function isDirecao(): bool
    {
        return in_array($this->perfil, ['admin', 'direcao']);
    }

    public function isProfessor(): bool
    {
        return $this->perfil === 'professor';
    }
}