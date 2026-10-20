<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransferenciaMatricula extends Model
{
    use HasFactory;

    protected $table = 'transferencias_matricula';

    protected $fillable = [
        'matricula_id',
        'turma_origem_id',
        'turma_destino_id',
        'data_transferencia',
        'motivo',
        'registado_por',
    ];

    protected $casts = [
        'data_transferencia' => 'date',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function turmaOrigem()
    {
        return $this->belongsTo(Turma::class, 'turma_origem_id');
    }

    public function turmaDestino()
    {
        return $this->belongsTo(Turma::class, 'turma_destino_id');
    }

    public function registadoPor()
    {
        return $this->belongsTo(User::class, 'registado_por');
    }
}