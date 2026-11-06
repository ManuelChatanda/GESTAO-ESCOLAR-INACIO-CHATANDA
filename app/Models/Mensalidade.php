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
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'data_vencimento' => 'date',
        'mes' => 'integer',
        'ano' => 'integer',
        'is_adiantamento' => 'boolean',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function pagamentos()
    {
        return $this->hasMany(Pagamento::class);
    }

    // ─── Atributos calculados ───
    public function getTotalPagoAttribute(): float
    {
        return (float) $this->pagamentos()->sum('valor_pago');
    }

    public function getSaldoAttribute(): float
    {
        return (float) ($this->valor - $this->total_pago);
    }

    // ─── Scopes ───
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

    // ─── Actualiza estado ───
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

    // ─── Labels ───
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
}