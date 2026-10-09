<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classe extends Model
{
    use HasFactory;

    protected $fillable = ['nome', 'ordem', 'nivel_ensino_id'];

    public function nivelEnsino()
    {
        return $this->belongsTo(NivelEnsino::class, 'nivel_ensino_id');
    }

    public function turmas()
    {
        return $this->hasMany(Turma::class);
    }
}