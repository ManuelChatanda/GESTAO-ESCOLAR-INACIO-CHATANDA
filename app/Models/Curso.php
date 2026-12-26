<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Curso extends Model
{
    use HasFactory;

    protected $fillable = ['nome', 'codigo', 'descricao', 'ativo', 'decreto_plano_estudos', 'nivel_qnq'];

    protected $casts = [
        'ativo' => 'boolean',
    ];

    public function turmas()
    {
        return $this->hasMany(Turma::class);
    }

    public function disciplinas()
    {
        return $this->hasMany(Disciplina::class);
    }
}