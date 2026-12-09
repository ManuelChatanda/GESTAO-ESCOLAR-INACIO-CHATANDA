<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Relatório diário de caixa</title>
    <style>
        @page { margin: 28px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 10px; }
        h1 { margin: 0 0 8px; text-align: center; font-size: 18px; }
        h2 { margin: 16px 0 6px; font-size: 12px; }
        p { margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { padding: 6px; border: 1px solid #9ca3af; }
        th { background: #f3f4f6; text-align: left; }
        .right { text-align: right; }
        .summary td:first-child { width: 55%; }
        .status { margin-top: 10px; padding: 8px; border: 1px solid #9ca3af; }
        .signature { margin-top: 42px; text-align: center; }
        .signature span { display: inline-block; width: 230px; padding-top: 5px; border-top: 1px solid #4b5563; }
    </style>
</head>
<body>
    <h1>RELATÓRIO DIÁRIO DE CAIXA</h1>
    <p><strong>Data da operação:</strong> {{ \Carbon\Carbon::parse($data)->format('d/m/Y') }}</p>
    <p><strong>Atendido por:</strong> {{ $utilizador->name }}</p>
    @if ($abertura)
        <p><strong>Caixa aberto em:</strong> {{ $abertura->aberta_em->format('d/m/Y H:i') }}</p>
    @endif
    <p><strong>Relatório gerado em:</strong> {{ now()->format('d/m/Y H:i') }}</p>

    <h2>Resumo por método</h2>
    <table class="summary">
        <thead>
            <tr>
                <th>Método</th>
                <th class="right">Recebimentos</th>
                <th class="right">Devoluções</th>
                <th class="right">Despesas</th>
                <th class="right">Saldo líquido</th>
            </tr>
        </thead>
        <tbody>
            @foreach ([
                'dinheiro' => 'Dinheiro',
                'transferencia' => 'Transferência',
                'multicaixa' => 'Multicaixa / TPA',
                'deposito' => 'Depósito',
            ] as $chave => $rotulo)
                <tr>
                    <td>{{ $rotulo }}</td>
                    <td class="right">{{ number_format($totais['metodos'][$chave]['recebido_centimos'] / 100, 2, ',', '.') }} Kz</td>
                    <td class="right">{{ number_format($totais['metodos'][$chave]['estornado_centimos'] / 100, 2, ',', '.') }} Kz</td>
                    <td class="right">{{ number_format($totais['metodos'][$chave]['despesas_centimos'] / 100, 2, ',', '.') }} Kz</td>
                    <td class="right">{{ number_format($totais['metodos'][$chave]['liquido_centimos'] / 100, 2, ',', '.') }} Kz</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="status">
        <p><strong>Fundo inicial:</strong> {{ number_format($totais['dinheiro_inicial_centimos'] / 100, 2, ',', '.') }} Kz</p>
        @if ($abertura?->observacao)
            <p><strong>Observação da abertura:</strong> {{ $abertura->observacao }}</p>
        @endif
        <p><strong>Dinheiro esperado na caixa:</strong> {{ number_format($totais['dinheiro_esperado_centimos'] / 100, 2, ',', '.') }} Kz</p>
        @if ($fecho)
            <p><strong>Dinheiro contado:</strong> {{ number_format((float) $fecho->dinheiro_contado, 2, ',', '.') }} Kz</p>
            <p><strong>Diferença:</strong> {{ number_format((float) $fecho->diferenca, 2, ',', '.') }} Kz</p>
            <p><strong>Estado do fecho:</strong> {{ $fecho->reaberto_em ? 'Reaberto' : 'Fechado' }} — {{ $fecho->fechado_em->format('d/m/Y H:i') }}</p>
            @if ($fecho->observacao)
                <p><strong>Observação:</strong> {{ $fecho->observacao }}</p>
            @endif
            @if ($fecho->motivo_reabertura)
                <p><strong>Motivo da reabertura:</strong> {{ $fecho->motivo_reabertura }}</p>
            @endif
        @else
            <p><strong>Estado do fecho:</strong> Ainda não fechado.</p>
        @endif
    </div>

    <h2>Movimentos do dia</h2>
    <table>
        <thead>
            <tr>
                <th>Tipo</th>
                <th>Descrição / aluno</th>
                <th>Método</th>
                <th class="right">Valor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pagamentos as $pagamento)
                <tr>
                    <td>{{ $pagamento->isEstorno() ? 'Devolução' : 'Recebimento' }}</td>
                    <td>{{ $pagamento->mensalidade?->matricula?->aluno?->nome_completo ?? $pagamento->mensalidade?->descricao ?? 'Aluno indisponível' }}</td>
                    <td>{{ ucfirst($pagamento->metodo) }}</td>
                    <td class="right">{{ number_format((float) $pagamento->valor_pago, 2, ',', '.') }} Kz</td>
                </tr>
            @endforeach
            @foreach ($despesas as $despesa)
                <tr>
                    <td>Despesa</td>
                    <td>{{ $despesa->categoria }} — {{ $despesa->descricao }}</td>
                    <td>{{ ucfirst($despesa->metodo) }}</td>
                    <td class="right">-{{ number_format((float) $despesa->valor, 2, ',', '.') }} Kz</td>
                </tr>
            @endforeach
            @if ($pagamentos->isEmpty() && $despesas->isEmpty())
                <tr><td colspan="4" class="right">Sem movimentos registados neste dia.</td></tr>
            @endif
        </tbody>
    </table>

    <div class="signature"><span>{{ $utilizador->name }} — Responsável pelo caixa</span></div>
</body>
</html>
