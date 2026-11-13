<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mensalidade extends Model
{
    use HasFactory;

    protected $fillable = [
        'matricula_id',
        'mes',
        'ano',
        'tipo',
        'origem',
        'is_adiantamento',
        'descricao',
        'valor',
        'estado',
        'data_vencimento',
        'documento_emitido_em',   // ✅ NOVO — data em que o pagamento foi usado para emitir o documento
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'data_vencimento' => 'date',
        'mes' => 'integer',
        'ano' => 'integer',
        'is_adiantamento' => 'boolean',
        'documento_emitido_em' => 'datetime',   // ✅ NOVO
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function pagamentos()
    {
        return $this->hasMany(Pagamento::class);
    }

    public function getTotalPagoAttribute(): float
    {
        return (float) $this->pagamentos()->sum('valor_pago');
    }

    public function getSaldoAttribute(): float
    {
        return (float) ($this->valor - $this->total_pago);
    }

    public function scopePropinas($query)
    {
        return $query->where('tipo', 'propina');
    }

    public function scopeTaxas($query)
    {
        return $query->whereIn('tipo', [
            'matricula_novo',
            'matricula_transferido',
            'inscricao',
            'cartao_estudante',
            'transporte',
            'uniforme',
            'renovacao',
            'certificado',
            'declaracao_notas',
            'declaracao_simples',
            'historico',
        ]);
    }

    public function scopePendentes($query)
    {
        return $query->whereIn('estado', ['pendente', 'atrasado']);
    }

    public function scopeAdiantamentos($query)
    {
        return $query->where('is_adiantamento', true);
    }

    /**
     * ✅ Documentos cujo pagamento está PAGO mas ainda NÃO foi usado (clicar → emite sem cobrar)
     */
    public function scopeDocumentoDisponivel($query)
    {
        return $query->where('estado', 'pago')->whereNull('documento_emitido_em');
    }

    /**
     * ✅ Documentos cujo pagamento já foi USADO (próxima emissão = segunda via = nova cobrança)
     */
    public function scopeDocumentoEmitido($query)
    {
        return $query->whereNotNull('documento_emitido_em');
    }

    public function actualizarEstado(): void
    {
        $pago = $this->total_pago;

        if ($pago >= $this->valor) {
            $this->estado = 'pago';
        } elseif ($this->data_vencimento->isPast()) {
            $this->estado = 'atrasado';
        } else {
            $this->estado = 'pendente';
        }

        $this->save();
    }

    public function labelTipo(): string
    {
        return match ($this->tipo) {
            'propina' => '💰 Propina',
            'matricula_novo' => '🎓 Matrícula',
            'matricula_transferido' => '🔁 Matrícula (Transf.)',
            'inscricao' => '📝 Inscrição',
            'cartao_estudante' => '🪪 Cartão de estudante',
            'transporte' => '🚌 Transporte',
            'uniforme' => '👕 Uniforme',
            'renovacao' => '🔄 Confirmação',
            'certificado' => '📜 Certificado',
            'declaracao_notas' => '📄 Declaração (com notas)',
            'declaracao_simples' => '📄 Declaração (simples)',
            'historico' => '📚 Histórico Escolar',
            'multa' => '⚠️ Multa',
            default => '📌 Outro',
        };
    }

    public function labelEstado(): string
    {
        return match ($this->estado) {
            'pendente' => '⏳ Pendente',
            'pago' => '✅ Pago',
            'atrasado' => '🔴 Atrasado',
            'isento' => '🟢 Isento',
            default => $this->estado,
        };
    }

    /**
     * ✅ Verifica se o pagamento deste documento já foi usado para emitir
     */
    public function jaFoiEmitido(): bool
    {
        return $this->documento_emitido_em !== null;
    }
}