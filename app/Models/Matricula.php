<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matricula extends Model
{
    use HasFactory;

    protected $fillable = [
        'aluno_id',
        'turma_id',
        'ano_lectivo_id',
        'data_matricula',
        'estado',
        'tipo_operacao',
        'primeira_matricula',
        'mes_adiantado',
        'ano_adiantado',
    ];

    protected $casts = [
        'data_matricula' => 'date',
        'primeira_matricula' => 'boolean',
        'mes_adiantado' => 'integer',
        'ano_adiantado' => 'integer',
    ];

    /** Ordem alfabética, como nas pautas. */
    public function scopePorNomeDoAluno($query)
    {
        return $query
            ->orderBy(Aluno::select('nome_completo')->whereColumn('alunos.id', 'matriculas.aluno_id'))
            ->orderBy('matriculas.id');
    }

    public function aluno()
    {
        return $this->belongsTo(Aluno::class);
    }

    public function turma()
    {
        return $this->belongsTo(Turma::class);
    }

    public function anoLectivo()
    {
        return $this->belongsTo(AnoLectivo::class);
    }

    public function notas()
    {
        return $this->hasMany(Nota::class);
    }

    public function presencas()
    {
        return $this->hasMany(Presenca::class);
    }

    public function mensalidades()
    {
        return $this->hasMany(Mensalidade::class);
    }

    public function resultadoAnual()
    {
        return $this->hasOne(ResultadoAnual::class);
    }

    public function transferencias()
    {
        return $this->hasMany(TransferenciaMatricula::class);
    }

    // ─── Helpers ───
    public function totalCobrado(): float
    {
        return (float) $this->mensalidades->sum('valor');
    }

    public function totalPago(): float
    {
        return (float) $this->mensalidades->sum(fn($m) => $m->total_pago);
    }

    public function saldo(): float
    {
        return $this->totalCobrado() - $this->totalPago();
    }
}