<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Configuracao extends Model
{
    protected $table = 'configuracoes';

    protected $fillable = [
        'nome_escola',
        'nif',
        'telefone',
        'email',
        'endereco',
        'logo',
        'data_expiracao',
        'governo_provincial',
        'decreto_criacao',
        'nome_director',
        'nome_subdirector',
        'regra_recurso',
        'regra_transicao_condicional',
        'regra_faltas',
    ];
    
    protected $casts = [
        'data_expiracao' => 'date',
        'regra_recurso' => 'boolean',
        'regra_transicao_condicional' => 'boolean',
        'regra_faltas' => 'boolean',
    ];

    /** Regras do regulamento que a escola activou. */
    public static function regrasDeAvaliacao(): array
    {
        $config = self::first();

        return [
            'recurso' => (bool) $config?->regra_recurso,
            'condicional' => (bool) $config?->regra_transicao_condicional,
            'faltas' => (bool) $config?->regra_faltas,
        ];
    }

    // Verifica se a licença ainda é válida
    public static function licencaAtiva(): bool
    {
        $config = self::first();
        if (!$config || !$config->data_expiracao) return true;
        return $config->data_expiracao->isFuture() || $config->data_expiracao->isToday();
    }

    // ✅ NOVO: Dias restantes até à expiração (null se sem prazo)
    public static function diasRestantes(): ?int
    {
        $config = self::first();
        if (!$config || !$config->data_expiracao) return null;

        $hoje = Carbon::today();
        $expiracao = $config->data_expiracao->copy()->startOfDay();

        if ($expiracao->lt($hoje)) return 0; // já expirou

        return (int) $hoje->diffInDays($expiracao);
    }

    // ✅ NOVO: Alerta se a licença expira em 2 dias ou menos
    public static function deveAlertar(): bool
    {
        $dias = self::diasRestantes();
        return $dias !== null && $dias <= 2;
    }
}