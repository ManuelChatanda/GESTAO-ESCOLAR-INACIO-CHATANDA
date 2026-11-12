<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvaliacaoContinua extends Model
{
    protected $table = 'avaliacoes_continuas';

    protected $fillable = [
        'matricula_id',
        'disciplina_id',
        'ano_lectivo_id',
        'periodo',
        'descricao',
        'tipo',
        'data_avaliacao',
        'nota',
        'peso',
        'observacao',
        'lancado_por',
        'bloqueado',
    ];

    protected $casts = [
        'data_avaliacao' => 'date',
        'nota' => 'decimal:2',
        'peso' => 'integer',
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

    public function labelTipo(): string
    {
        return match ($this->tipo) {
            'ficha'          => '📝 Ficha',
            'trabalho_casa'  => '🏠 Trabalho de casa',
            'trabalho_grupo' => '👥 Trabalho de grupo',
            'participacao'   => '🙋 Participação',
            'oral'           => '🎤 Oral',
            'pratico'        => '🔬 Prático',
            default          => '📌 Outro',
        };
    }
}