<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Mini-Pauta - {{ $turma->nome ?? '' }} - {{ $disciplina->nome ?? '' }}</title>
    <style>
        @page { margin: 15px 20px; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; color: #000; font-size: 9px; background-color: #ffffff !important; }
        
        /* Cabeçalho */
        .header { text-align: center; margin-bottom: 15px; }
        .crest { display: block; width: 60px; height: auto; margin: 0 auto 5px; }
        .institution h1 { margin: 0; font-size: 12px; font-weight: bold; text-transform: uppercase; }
        .institution p { margin: 2px 0; font-size: 11px; text-transform: uppercase; }
        .title { text-align: center; margin: 15px 0 10px; }
        .title h2 { margin: 0; color: #d32f2f; font-size: 16px; text-transform: uppercase; font-weight: bold; }
        
        /* Detalhes */
        .details { width: 100%; border-collapse: collapse; margin-bottom: 5px; border: none; }
        .details td { border: none; padding: 2px 5px; font-size: 11px; font-weight: bold; }
        
        /* Tabela de Notas */
        .grades { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 5px; }
        
        /* Bordas */
        .grades th, .grades td { 
            border: 1px solid #000 !important; 
            padding: 3px 2px; 
            text-align: center; 
            color: #000000 !important;
        }
        
        /* A COR AMARELA APENAS PARA O CABEÇALHO */
        .bg-yellow { 
            background-color: #fce205 !important; 
        }
        
        /* Fundo Branco para Nº e Nome */
        .bg-white {
            background-color: #ffffff !important;
        }
        
        .grades th { font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .grades thead { display: table-header-group; }
        
        /* Larguras */
        .grades .number { width: 4%; }
        .grades .name { 
            width: 25%; 
            text-align: left; 
            padding-left: 5px; 
            font-family: Arial, Helvetica, sans-serif !important;
        }
        .grades .note { width: 5%; }
        .grades .mfd { width: 6%; }
        .grades .observation { width: 15%; text-align: left; }
        
        /* Cores originais para notas baixas/altas */
        .negative { color: #d32f2f !important; font-weight: bold; }
        .positive { color: #2e7d32 !important; font-weight: bold; }
        .grades td.nota-negativa { color: #d32f2f !important; font-weight: bold; }
        .grades td.nota-positiva { color: #1565c0 !important; font-weight: bold; }
        
        /* Assinaturas */
        .signatures { width: 100%; margin-top: 40px; border-collapse: collapse; }
        .signatures td { width: 33.3%; text-align: center; padding-top: 30px; font-size: 10px; }
        .signature-line { border-top: 1px solid #000; display: inline-block; width: 80%; padding-top: 4px; }
    </style>
</head>
<body>
    <!-- CABEÇALHO -->
    <div class="header">
        @if (!empty($brasaoBase64))
            <div><img class="crest" src="{{ $brasaoBase64 }}" alt="Brasão da República de Angola"></div>
        @endif
        <div class="institution">
            <h1>REPÚBLICA DE ANGOLA</h1>
            <h1>GOVERNO PROVINCIAL DE LUANDA</h1>
            <h1>GABINETE PROVINCIAL DA EDUCAÇÃO</p>
      
        </div>
    </div>

    <!-- TÍTULO -->
    <div class="title">
        <h2>MINI-PAUTA</h2>
    </div>

    <!-- DETALHES -->
    <table class="details">
        <tr>
            <td style="text-align: left;">DISCIPLINA DE: <span style="text-transform: uppercase;">{{ $disciplina->nome ?? '________' }}</span></td>
            <td style="text-align: center;">CLASSE: {{ $turma->classe->nome ?? '___' }}</td>
            <td style="text-align: center;">TURMA: {{ $turma->nome ?? '___' }}</td>
            <td style="text-align: right;">ANO LECTIVO: {{ $turma->anoLectivo->designacao ?? '____' }}</td>
        </tr>
    </table>

    <!-- TABELA DE NOTAS -->
    <table class="grades">
        <thead>
            <tr>
                <!-- Cabeçalho Amarelo -->
                <th rowspan="2" class="number bg-white">Nº</th>
                <th rowspan="2" class="name bg-white">NOME COMPLETO</th>
                <th colspan="4" class="bg-yellow">1º TRIMESTRE</th>
                <th colspan="4" class="bg-yellow">2º TRIMESTRE</th>
                <th colspan="4" class="bg-yellow">3º TRIMESTRE</th>
                <th rowspan="2" class="mfd bg-yellow">MFD</th>
                <th rowspan="2" class="observation bg-yellow">OBSERVAÇÃO</th>
            </tr>
            <tr>
                <!-- Cabeçalho Amarelo -->
                <th class="note bg-yellow">MAC</th>
                <th class="note bg-yellow">NPP</th>
                <th class="note bg-yellow">NPT</th>
                <th class="note bg-yellow">MT1</th>
                
                <th class="note bg-yellow">MAC</th>
                <th class="note bg-yellow">NPP</th>
                <th class="note bg-yellow">NPT</th>
                <th class="note bg-yellow">MT2</th>
                
                <th class="note bg-yellow">MAC</th>
                <th class="note bg-yellow">NPP</th>
                <th class="note bg-yellow">NPT</th>
                <th class="note bg-yellow">MT3</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($matriculas as $matricula)
                @php
                    // LÓGICA EXATA DO SEU CÓDIGO ANTIGO
                    $nota = $notas->get($matricula->id);
                    $classificacao = $nota?->classificacao_qualitativa;
                    $classeCorNota = fn ($valor) => $criterios['maximo'] === 20 && $valor !== null
                        ? ((float) $valor < 10 ? 'nota-negativa' : 'nota-positiva')
                        : '';
                    $situacao = $criterios['qualitativo']
                        ? app(\App\Services\CalculadoraNotas::class)->situacaoQualitativa($classificacao)
                        : $nota?->situacao;
                @endphp
                
                <tr>
                    <!-- Células Brancas (Notas) -->
                    <td class="bg-white">{{ $loop->iteration }}.</td>
                    <td class="name bg-white">{{ $matricula->aluno->nome_completo }}</td>
                    
                    <!-- 1º Trimestre -->
                    @if ($criterios['qualitativo'])
                        <td>{{ \App\Services\CalculadoraNotas::nomeClassificacao($nota?->mac_qualitativa) ?: '—' }}</td>
                        <td>{{ \App\Services\CalculadoraNotas::nomeClassificacao($nota?->prova_professor_qualitativa) ?: '—' }}</td>
                        <td>{{ \App\Services\CalculadoraNotas::nomeClassificacao($nota?->prova_trimestral_qualitativa) ?: '—' }}</td>
                        <td class="{{ $situacao === 'reprovado' ? 'negative' : ($situacao === 'aprovado' ? 'positive' : '') }}">
                            {{ \App\Services\CalculadoraNotas::nomeClassificacao($classificacao) ?: '—' }}
                        </td>
                    @else
                        <td class="{{ $classeCorNota($nota?->mac) }}">{{ $nota?->mac ?? '—' }}</td>
                        <td class="{{ $classeCorNota($nota?->prova_professor) }}">{{ $nota?->prova_professor ?? '—' }}</td>
                        <td class="{{ $classeCorNota($nota?->prova_trimestral) }}">{{ $nota?->prova_trimestral ?? '—' }}</td>
                        <td class="{{ $classeCorNota($nota?->media_final) }}">{{ $nota?->media_final !== null ? number_format((float) $nota->media_final, 0, ',', '.') : '—' }}</td>
                    @endif
                    
                    <!-- 2º Trimestre (Vazio) -->
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    
                    <!-- 3º Trimestre (Vazio) -->
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    
                    <!-- MFD (Vazio) -->
                    <td></td>
                    
                    <!-- OBSERVAÇÃO -->
                    <td class="observation">{{ $nota?->apreciacao_descritiva ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="17" class="bg-white">Não há matrículas activas nesta turma.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- ASSINATURAS -->
    <table class="signatures">
        <tr>
            <td><span class="signature-line">O(a) Professor(a)</span></td>
            <td><span class="signature-line">O(a) Subdirector(a) Pedagógico(a)</span></td>
            <td><span class="signature-line">O(a) Director(a)</span></td>
        </tr>
    </table>
</body>
</html>