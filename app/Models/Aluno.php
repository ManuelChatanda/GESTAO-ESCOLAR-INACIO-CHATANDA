<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Aluno extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'numero_matricula',
        'nome_completo',
        'data_nascimento',
        'sexo',
        'numero_bi',
        'morada',
        'nome_encarregado',
        'contacto_encarregado',
        'email_encarregado',
        'estado',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
    ];

    public function matriculas()
    {
        return $this->hasMany(Matricula::class);
    }

    public function turmas()
    {
        return $this->belongsToMany(Turma::class, 'matriculas')
                    ->withPivot(['ano_lectivo_id', 'data_matricula', 'estado'])
                    ->withTimestamps();
    }

    public function criadoPor()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function atualizadoPor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}