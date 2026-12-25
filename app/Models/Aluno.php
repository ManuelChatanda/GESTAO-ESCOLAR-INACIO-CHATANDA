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
        'identificador_unico',
        'nome_completo',
        'data_nascimento',
        'sexo',
        'tipo_aluno',
        'ano_primeira_matricula_id',
        'nome_pai',             // NOVO
        'nome_mae',             // NOVO
        'numero_bi',
        'naturalidade',         // NOVO
        'provincia',            // NOVO
        'nacionalidade',
        'data_emissao_bi',      // NOVO
        'data_validade_bi',     // NOVO
        'morada',
        'estado',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
        'data_emissao_bi' => 'date',   // NOVO
        'data_validade_bi' => 'date',  // NOVO
        'tipo_aluno' => 'string',
    ];

    // ─── Relações ───
    public function matriculas()
    {
        return $this->hasMany(Matricula::class);
    }

    public function documentos()
    {
        return $this->hasMany(AlunoDocumento::class);
    }

    public function turmas()
    {
        return $this->belongsToMany(Turma::class, 'matriculas')
                    ->withPivot(['ano_lectivo_id', 'data_matricula', 'estado'])
                    ->withTimestamps();
    }

    public function anoPrimeiraMatricula()
    {
        return $this->belongsTo(AnoLectivo::class, 'ano_primeira_matricula_id');
    }

    public function criadoPor()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function atualizadoPor()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // ─── Helpers ───
    /** O que os documentos oficiais pedem e ainda não está na ficha. */
    public function dadosEmFalta(): array
    {
        return array_values(array_filter([
            'nome_pai' => 'nome do pai',
            'nome_mae' => 'nome da mãe',
            'nacionalidade' => 'nacionalidade',
            'naturalidade' => 'naturalidade',
            'provincia' => 'província',
            'numero_bi' => 'n.º do BI',
            'identificador_unico' => 'identificador único',
        ], fn ($nome, $campo) => blank($this->{$campo}), ARRAY_FILTER_USE_BOTH));
    }

    public function isNovo(): bool
    {
        return $this->tipo_aluno === 'novo';
    }

    public function isAntigo(): bool
    {
        return $this->tipo_aluno === 'antigo';
    }

    public function isTransferido(): bool
    {
        return $this->tipo_aluno === 'transferido';
    }

    public function precisaMatricula(): bool
    {
        return in_array($this->tipo_aluno, ['novo', 'transferido']);
    }

    public function precisaConfirmacao(): bool
    {
        return in_array($this->tipo_aluno, ['antigo', 'concluinte']);
    }

    public function labelTipoAluno(): string
    {
        return match ($this->tipo_aluno) {
            'novo' => '🆕 Novo',
            'antigo' => '🔄 Antigo',
            'transferido' => '🔁 Transferido',
            'concluinte' => '🎓 Concluinte',
            default => '❓',
        };
    }
}