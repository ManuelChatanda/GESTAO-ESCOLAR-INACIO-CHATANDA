<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Recibo geral de pagamentos</title>
    <style>
        @page { margin: 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 10px; }
        .header { width: 100%; margin-bottom: 18px; }
        h1 { margin: 0 0 4px; text-align: center; font-size: 18px; }
        .muted { color: #4b5563; }
        .summary { width: 100%; margin: 12px 0; border-collapse: collapse; }
        .summary td { padding: 5px 6px; }
        table.payments { width: 100%; border-collapse: collapse; }
        .payments th, .payments td { padding: 8px 7px; border: 1px solid #9ca3af; }
        .payments th { background: #f3f4f6; text-align: left; }
        .text-right { text-align: right; }
        .total { margin-top: 14px; text-align: right; font-size: 14px; font-weight: bold; }
        .empty { padding: 18px; text-align: center; color: #6b7280; }
        .footer { margin-top: 28px; text-align: center; color: #4b5563; font-size: 9px; }
    </style>
</head>
<body>
    @if ($escola?->nome_escola || $escola?->nif || $escola?->telefone || $escola?->email)
        <div class="header">
            @if ($escola?->nome_escola)
                <h1>{{ $escola->nome_escola }}</h1>
            @endif
            @if ($escola?->nif)
                <div class="muted">NIF: {{ $escola->nif }}</div>
            @endif
            @if ($escola?->telefone || $escola?->email)
                <div class="muted">{{ $escola->telefone }}{{ $escola->telefone && $escola->email ? ' · ' : '' }}{{ $escola->email }}</div>
            @endif
        </div>
    @endif

    <h1>RECIBO GERAL DE PAGAMENTOS</h1>
    <table class="summary">
        <tr>
            <td><strong>Aluno:</strong> {{ $aluno->nome_completo }}</td>
            <td><strong>N.º de matrícula:</strong> {{ $aluno->numero_matricula }}</td>
        </tr>
        <tr>
            <td><strong>Ano letivo:</strong> {{ $anoLectivo?->designacao ?? '—' }}</td>
            <td><strong>Turma:</strong> {{ $matricula?->turma?->nome ?? '—' }}</td>
        </tr>
        <tr>
            <td colspan="2"><strong>Emitido em:</strong> {{ now()->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    @php
        $tipos = [
            'propina' => 'Propina',
            'matricula_novo' => 'Matrícula',
            'matricula_transferido' => 'Matrícula (Transferência)',
            'inscricao' => 'Inscrição',
            'cartao_estudante' => 'Cartão de estudante',
            'transporte' => 'Transporte',
            'uniforme' => 'Uniforme',
            'renovacao' => 'Confirmação',
            'certificado' => 'Certificado',
            'multa' => 'Multa',
            'outro' => 'Outro',
        ];
        $metodos = [
            'dinheiro' => 'Dinheiro',
            'transferencia' => 'Transferência',
            'multicaixa' => 'Multicaixa / TPA',
            'deposito' => 'Depósito',
        ];
    @endphp

    <table class="payments">
        <thead>
            <tr>
                <th>Data</th>
                <th>Referência</th>
                <th>Tipo de cobrança</th>
                <th>Método</th>
                <th class="text-right">Valor pago</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pagamentos as $pagamento)
                @php($cobranca = $pagamento->mensalidade)
                <tr>
                    <td>{{ $pagamento->data_pagamento?->format('d/m/Y') ?? '—' }}</td>
                    <td>
                        {{ $cobranca?->descricao ?? ($cobranca?->tipo === 'propina' ? ($cobranca->mes . '/' . $cobranca->ano) : '—') }}
                    </td>
                    <td>
                        {{ $tipos[$cobranca?->tipo ?? ''] ?? 'Outro' }}
                        @if ($pagamento->isEstorno())
                            <br><small>Devolução do recebimento #{{ $pagamento->estorno_de_id }} — {{ $pagamento->motivo_estorno }}</small>
                        @endif
                    </td>
                    <td>{{ $metodos[$pagamento->metodo] ?? ucfirst($pagamento->metodo) }}</td>
                    <td class="text-right">{{ number_format($financeiro->centimos($pagamento->valor_pago) / 100, 2, ',', '.') }} Kz</td>
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="5">Ainda não há pagamentos registados neste ano letivo.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="total">
        Total líquido recebido: {{ number_format($totalPagoCentimos / 100, 2, ',', '.') }} Kz
    </div>
    <div class="footer">Este documento reúne os pagamentos registados para o aluno no ano letivo indicado.</div>
</body>
</html>
