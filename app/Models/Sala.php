<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sala extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'bloco',
        'capacidade',
        'ativo',
    ];

    protected $casts = [
        'capacidade' => 'integer',
        'ativo' => 'boolean',
    ];

    public function turmas()
    {
        return $this->hasMany(Turma::class);
    }
}