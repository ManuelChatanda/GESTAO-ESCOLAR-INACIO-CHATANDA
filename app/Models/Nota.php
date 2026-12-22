<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nota extends Model
{
    use HasFactory;

    protected $fillable = [
        'matricula_id',
        'disciplina_id',
        'ano_lectivo_id',
        'periodo',
        'mac',
        'prova_professor',
        'prova_trimestral',
        'exame',
        'recurso',
        'media_final',
        'situacao',
        'mac_qualitativa',
        'prova_professor_qualitativa',
        'prova_trimestral_qualitativa',
        'classificacao_qualitativa',
        'apreciacao_descritiva',
        'lancado_por',
        'alterado_por',
        'bloqueado',
    ];

    protected $casts = [
        'mac' => 'decimal:2',
        'prova_professor' => 'decimal:2',
        'prova_trimestral' => 'decimal:2',
        'exame' => 'decimal:2',
        'recurso' => 'decimal:2',
        'media_final' => 'decimal:2',
        'bloqueado' => 'boolean',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function disciplina()
    {
        return $this->belongsTo(Disciplina::class);
    }

    public function anoLectivo()
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    public function lancadoPor()
    {
        return $this->belongsTo(User::class, 'lancado_por');
    }

    public function alteradoPor()
    {
        return $this->belongsTo(User::class, 'alterado_por');
    }
}