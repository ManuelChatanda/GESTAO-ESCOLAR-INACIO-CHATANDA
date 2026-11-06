<?php

namespace App\Services;

class CalculadoraNotas
{
    public const CLASSIFICACOES_QUALITATIVAS = [
        'excelente' => 'Excelente',
        'bom' => 'Bom',
        'suficiente' => 'Suficiente',
        'insuficiente' => 'Insuficiente',
    ];

    public const CLASSIFICACOES_SECUNDARIO = [
        'excelente' => 'Excelente',
        'bom' => 'Bom',
        'suficiente' => 'Suficiente',
        'insuficiente' => 'Insuficiente',
        'mau' => 'Mau',
    ];

    public function mediaPeriodo(?float $mac, ?float $provaProfessor, ?float $provaTrimestral): ?float
    {
        if ($mac === null || $provaProfessor === null || $provaTrimestral === null) {
            return null;
        }

        return round(($mac + $provaProfessor + $provaTrimestral) / 3);
    }

    public function criterios(?string $nivelEnsino, ?int $ordemClasse): array
    {
        $primario = $nivelEnsino !== null
            ? str_contains(strtolower($nivelEnsino), 'prim')
            : ($ordemClasse !== null && $ordemClasse <= 6);
        $qualitativo = $primario && $ordemClasse !== null && $ordemClasse <= 4;
        $maximo = $primario ? 10 : 20;

        return [
            'qualitativo' => $qualitativo,
            'primario' => $primario,
            'minimo' => $primario ? 1 : 0,
            'maximo' => $maximo,
            'aprovacao' => $primario ? 5 : 10,
            'escala' => $primario ? '1 a 10' : '0 a 20',
        ];
    }

    public function situacao(?float $media, int $notaAprovacao = 10): ?string
    {
        if ($media === null) {
            return null;
        }

        return $media >= $notaAprovacao ? 'aprovado' : 'reprovado';
    }

    public function classificacao(?float $media, bool $primario): ?string
    {
        if ($media === null) {
            return null;
        }

        if ($primario) {
            return match (true) {
                $media >= 9 => 'excelente',
                $media >= 7 => 'bom',
                $media >= 5 => 'suficiente',
                default => 'insuficiente',
            };
        }

        return match (true) {
            $media >= 17 => 'excelente',
            $media >= 14 => 'bom',
            $media >= 10 => 'suficiente',
            $media >= 6 => 'insuficiente',
            default => 'mau',
        };
    }

    public static function nomeClassificacao(?string $classificacao): ?string
    {
        if ($classificacao === null) {
            return null;
        }

        return self::CLASSIFICACOES_QUALITATIVAS[$classificacao]
            ?? self::CLASSIFICACOES_SECUNDARIO[$classificacao]
            ?? null;
    }

    public function situacaoQualitativa(?string $classificacao): ?string
    {
        if ($classificacao === null) {
            return null;
        }

        return in_array($classificacao, ['excelente', 'bom', 'suficiente'], true)
            ? 'aprovado'
            : 'reprovado';
    }
}
