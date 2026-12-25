<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NivelEnsino extends Model
{
    use HasFactory;

    protected $table = 'niveis_ensino';

    protected $fillable = ['nome', 'ordem', 'decreto_plano_estudos', 'nivel_qnq'];

    public function classes()
    {
        return $this->hasMany(Classe::class, 'nivel_ensino_id');
    }
}