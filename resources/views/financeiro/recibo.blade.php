<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $pagamento->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 12px; }
        h1 { text-align: center; font-size: 20px; margin-bottom: 4px; }
        .subtitle { text-align: center; margin-bottom: 24px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 9px; border-bottom: 1px solid #d1d5db; }
        td:first-child { width: 40%; font-weight: bold; }
        .amount { font-size: 18px; font-weight: bold; }
        .footer { margin-top: 45px; text-align: center; color: #4b5563; font-size: 10px; }
    </style>
</head>
<body>
    <h1>{{ config('app.name', 'Escola') }}</h1>
    <div class="subtitle">RECIBO DE PAGAMENTO N.º {{ str_pad((string) $pagamento->id, 6, '0', STR_PAD_LEFT) }}</div>
    <table>
        <tr><td>Aluno</td><td>{{ $pagamento->mensalidade->matricula->aluno->nome_completo }}</td></tr>
        <tr><td>N.º de matrícula</td><td>{{ $pagamento->mensalidade->matricula->aluno->numero_matricula }}</td></tr>
        <tr><td>Turma</td><td>{{ $pagamento->mensalidade->matricula->turma->nome ?? '—' }}</td></tr>
        <tr><td>Referente a</td><td>Mensalidade {{ $pagamento->mensalidade->mes }}/{{ $pagamento->mensalidade->ano }}</td></tr>
        <tr><td>Data do pagamento</td><td>{{ $pagamento->data_pagamento->format('d/m/Y') }}</td></tr>
        <tr><td>Meio de pagamento</td><td>{{ ucfirst(str_replace('_', ' ', $pagamento->metodo)) }}</td></tr>
        <tr><td>Referência</td><td>{{ $pagamento->referencia ?: '—' }}</td></tr>
        <tr><td>Valor recebido</td><td class="amount">{{ number_format($financeiro->centimos($pagamento->valor_pago) / 100, 2, ',', '.') }} Kz</td></tr>
        <tr><td>Saldo desta mensalidade</td><td>{{ number_format($saldoCentimos / 100, 2, ',', '.') }} Kz</td></tr>
        <tr><td>Registado por</td><td>{{ $pagamento->registadoPor->name ?? '—' }}</td></tr>
    </table>
    <div class="footer">
        Documento emitido pelo sistema de gestão escolar.<br>
        Este recibo comprova apenas o valor recebido acima.
    </div>
</body>
</html>
