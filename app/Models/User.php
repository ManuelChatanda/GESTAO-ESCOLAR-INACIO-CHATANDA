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

    public function turmas()
    {
        return $this->belongsToMany(Turma::class, 'turma_disciplina_professor')
                    ->withPivot('disciplina_id')
                    ->withTimestamps();
    }

    public function disciplinas()
    {
        return $this->belongsToMany(Disciplina::class, 'turma_disciplina_professor')
                    ->withPivot('turma_id')
                    ->withTimestamps();
    }

    public function alertas()
    {
        return $this->hasMany(Alerta::class);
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