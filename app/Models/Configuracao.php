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
    ];
    
    protected $casts = [
        'data_expiracao' => 'date',
    ];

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