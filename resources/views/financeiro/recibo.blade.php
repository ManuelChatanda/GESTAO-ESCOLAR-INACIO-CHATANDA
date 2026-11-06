<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Recibo {{ $pagamento->id }}</title>
    <style>
        body { 
            font-family: Arial, Helvetica, sans-serif; 
            color: #000; 
            font-size: 12px; 
            margin: 20px;
        }
        
        /* Caixa Principal do Recibo */
        .recibo-box { 
            border: 2px solid #000; 
            padding: 15px; 
            max-width: 600px; 
            margin: 20px auto 0 auto;
        }
        
        .subtitle { 
            text-align: center; 
            font-weight: bold; 
            font-size: 16px; 
            text-decoration: underline; 
            margin-bottom: 20px; 
            margin-top: 10px;
            text-transform: uppercase; 
        }

        /* Tabela de Layout */
        .layout-table { width: 100%; border-collapse: collapse; }
        .layout-table td { vertical-align: top; padding: 0; }
        
        /* Estilo das Caixas */
        .box { 
            border: 1px solid #000; 
            padding: 8px; 
            min-height: 45px;
            margin-bottom: -1px; 
            margin-right: -1px;
        }
        .label { 
            font-size: 10px; 
            font-weight: bold; 
            text-transform: uppercase; 
            display: block; 
            margin-bottom: 5px;
        }
        .value { 
            font-size: 14px; 
            font-weight: bold;
            display: block; 
        }
        .value-amount {
            font-size: 16px;
            font-weight: bold;
            text-align: right;
        }

        /* Rodapé pequeno */
        .footer { margin-top: 20px; text-align: center; font-size: 9px; color: #555; }
    </style>
</head>
<body>

    @php
        // Dicionário para converter o número do mês em texto por extenso
        $meses = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
        ];
        
        $mensalidade = $pagamento->mensalidade;
        $mesAtual = $mensalidade?->mes;
        $mesExtenso = $mesAtual ? ($meses[(int)$mesAtual] ?? $mesAtual) : '—';
        $nomeAluno = $mensalidade?->matricula?->aluno?->nome_completo ?? '—';
        $tipoPagamento = match ($mensalidade?->tipo) {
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
            null => 'Pagamento',
            default => 'Outro',
        };
    @endphp

    <!-- Início do Formato do Recibo -->
    <div class="recibo-box">
        
        <div class="subtitle">COMPROVATIVO DE PAGAMENTO</div>

        <!-- Grelha de Informações -->
        <table class="layout-table">
            <tr>
                <!-- Coluna Esquerda: Data -->
                <td style="width: 50%;">
                    <div class="box">
                        <span class="label">Data de Pagamento:</span>
                        <span class="value">{{ \Carbon\Carbon::parse($pagamento->data_pagamento)->format('d/m/Y') }}</span>
                    </div>
                </td>
                <!-- Coluna Direita: Valor -->
                <td style="width: 50%;">
                    <div class="box">
                        <span class="label">Valor Pago</span>
                        <div class="value-amount">{{ number_format($pagamento->valor_pago / 100, 2, ',', '.') }} Kz</div>
                    </div>
                </td>
            </tr>
            <tr>
                @if ($mensalidade?->tipo === 'propina')
                    <td style="width: 50%;">
                        <div class="box">
                            <span class="label">Propina referente ao mês:</span>
                            <span class="value">{{ $mesExtenso }}{{ $mensalidade->ano ? '/'.$mensalidade->ano : '' }}</span>
                        </div>
                    </td>
                @endif
                <td @if ($mensalidade?->tipo !== 'propina') colspan="2" @else style="width: 50%;" @endif>
                    <div class="box">
                        <span class="label">Tipo de cobrança</span>
                        <span class="value">{{ $tipoPagamento }}</span>
                    </div>
                </td>
            </tr>
            <tr>
                <!-- Linha extra: Apenas Nome do Aluno -->
                <td colspan="2">
                    <div class="box">
                        <span class="label">NOME</span>
                        <span class="value">{{ $nomeAluno }}</span>
                    </div>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>