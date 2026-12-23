<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Pauta Geral - {{ $turma->nome }}</title>
    <style>
        @page { margin: 18px; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #000; font-size: 8px; }
        .header { margin-bottom: 10px; text-align: center; }
        .crest { width: 48px; height: auto; margin-bottom: 4px; }
        .institution { font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .title { margin: 10px 0; text-align: center; font-size: 15px; font-weight: bold; }
        .details { width: 100%; margin-bottom: 8px; border-collapse: collapse; }
        .details td { padding: 3px 5px; font-size: 9px; font-weight: bold; }
        .grades { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .grades th, .grades td { border: 1px solid #000; padding: 3px 2px; text-align: center; }
        .grades th { background: #f0f0f0; font-size: 7px; }
        .grades th.grade { padding: 3px 0; font-size: 6px; }
        .grades tr { page-break-inside: avoid; }
        .grades thead { display: table-header-group; }
        .grades .number { width: 2%; }
        .grades .student { width: 14%; text-align: left; }
        .grades .result { width: 6%; }
        .negative { color: #d32f2f; font-weight: bold; }
        .positive { color: #1565c0; font-weight: bold; }
        .grades td.final { background: #f7f7f7; }
        .legend { margin-top: 6px; font-size: 8px; }
        .pending { color: #8a5700; }
        .signatures { width: 100%; margin-top: 35px; border-collapse: collapse; }
        .signatures td { width: 33.3%; padding-top: 28px; text-align: center; font-size: 9px; }
        .signature-line { display: inline-block; width: 80%; padding-top: 4px; border-top: 1px solid #000; }
        .footer { margin-top: 10px; text-align: right; font-size: 7px; }
    </style>
</head>
<body>
    @php
        $comExame = $disciplinas->mapWithKeys(fn ($d) => [
            $d->id => ! $criterios['qualitativo']
                && \App\Services\CalculadoraResultadoAnual::temExame($ordemClasse, $d->tem_exame),
        ]);
        $formatar = fn ($valor) => match (true) {
            $valor === null => '—',
            // Só a inicial, para as quatro colunas por disciplina caberem na folha (ver legenda).
            $criterios['qualitativo'] => mb_strtoupper(mb_substr($valor, 0, 1)),
            default => number_format((float) $valor, 0, ',', '.'),
        };
        $corNota = fn ($valor) => match (true) {
            $valor === null => '',
            $criterios['qualitativo'] => $valor === 'insuficiente' ? 'negative' : 'positive',
            default => (float) $valor < $criterios['aprovacao'] ? 'negative' : 'positive',
        };
        // As colunas das notas repartem o espaço restante, para a pauta caber sempre na folha.
        $totalColunas = max(1, $disciplinas->count() * 4 + $comExame->filter()->count());
        $larguraColuna = 78 / $totalColunas;
        $tamanhoLetra = $totalColunas > 64 ? 6 : ($totalColunas > 52 ? 7 : 8);
        $pesoExame = \App\Services\CalculadoraResultadoAnual::pesoExame($ordemClasse);
    @endphp
    <div class="header">
        @if (!empty($brasaoBase64))
            <img class="crest" src="{{ $brasaoBase64 }}" alt="Brasão da República de Angola">
        @endif
        @include('pdfs.partials.instituicao')
    </div>

    <div class="title">PAUTA GERAL FINAL</div>

    <table class="details">
        <tr>
            <td>CLASSE: {{ $turma->classe?->nome ?? '—' }}</td>
            <td>TURMA: {{ $turma->nome }}</td>
            {{-- ✅ NOVO: Período (Turno) --}}
            <td>PERÍODO: {{ $turma->turno ?? '—' }}</td>
            <td>ANO LECTIVO: {{ $turma->anoLectivo?->designacao ?? '—' }}</td>
            @if ($turma->curso)
                <td>CURSO: {{ $turma->curso->nome }}</td>
            @endif
        </tr>
    </table>

    <table class="grades" style="font-size: {{ $tamanhoLetra }}px;">
        <thead>
            <tr>
                <th rowspan="2" class="number">N.º</th>
                <th rowspan="2" class="student">NOME COMPLETO</th>
                @foreach ($disciplinas as $disciplina)
                    <th colspan="{{ $comExame[$disciplina->id] ? 5 : 4 }}" style="width: {{ round($larguraColuna * ($comExame[$disciplina->id] ? 5 : 4), 3) }}%;">{{ $disciplina->nome }}</th>
                @endforeach
                <th rowspan="2" class="result">RESULTADO FINAL</th>
            </tr>
            <tr>
                @foreach ($disciplinas as $disciplina)
                    <th class="grade">MT1</th>
                    <th class="grade">MT2</th>
                    <th class="grade">MT3</th>
                    @if ($comExame[$disciplina->id])
                        <th class="grade">EX</th>
                        <th class="grade">MFED</th>
                    @else
                        <th class="grade">{{ $criterios['qualitativo'] ? 'CF' : 'MFD' }}</th>
                    @endif
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($registos as $registo)
                @php
                    $resultadoAnual = $registo['resultado_anual'];
                    $resultadoCodigo = $resultadoAnual['resultado'] ?? 'pendente';
                    $condicional = str_starts_with((string) ($resultadoAnual['motivo'] ?? ''), \App\Services\CalculadoraResultadoAnual::TRANSICAO_CONDICIONAL);
                    $resultadoLabel = match ($resultadoCodigo) {
                        'transita' => $condicional ? 'TRANSITA (C)' : 'TRANSITA',
                        'conclui' => 'CONCLUI',
                        'repete' => 'N/TRANSITA',
                        'pendente' => empty($resultadoAnual['recurso']) ? 'Pendente' : 'RECURSO',
                        default => ucfirst(str_replace('_', ' ', $resultadoCodigo)),
                    };
                    $resultadoClasse = match ($resultadoCodigo) {
                        'transita', 'conclui' => 'positive',
                        'repete' => 'negative',
                        default => 'pending',
                    };
                @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="student">{{ $registo['aluno']?->nome_completo ?? '—' }}</td>
                    @foreach ($disciplinas as $disciplina)
                        @php($resultadoDisciplina = $registo['resultados'][$disciplina->id] ?? null)
                        @foreach (['1_trimestre', '2_trimestre', '3_trimestre'] as $periodo)
                            @php($trimestre = $resultadoDisciplina['trimestres'][$periodo] ?? null)
                            @php($valor = $criterios['qualitativo'] ? ($trimestre['classificacao'] ?? null) : ($trimestre['media'] ?? null))
                            <td class="{{ $corNota($valor) }}">{{ $formatar($valor) }}</td>
                        @endforeach
                        @if ($comExame[$disciplina->id])
                            @php($exame = $resultadoDisciplina['exame'] ?? null)
                            <td class="{{ $corNota($exame) }}">{{ $exame === null ? '—' : rtrim(rtrim(number_format((float) $exame, 2, ',', ''), '0'), ',') }}</td>
                        @endif
                        @php($final = $criterios['qualitativo'] ? ($resultadoDisciplina['classificacao_anual'] ?? null) : ($resultadoDisciplina['media_anual'] ?? null))
                        <td class="final {{ $corNota($final) }}">{{ $formatar($final) }}@if ($resultadoDisciplina['recurso'] ?? false)<sup>R</sup>@endif</td>
                    @endforeach
                    <td class="{{ $resultadoClasse }}">
                        {{ $resultadoLabel }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 3 + ($disciplinas->count() * 4) + $comExame->filter()->count() }}">Não há matrículas activas nesta turma.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="legend">
        @if ($criterios['qualitativo'])
            E – Excelente · B – Bom · S – Suficiente · I – Insuficiente · CF – Classificação final (3.º trimestre)
        @else
            MT – Média trimestral · MFD = (MT1 + MT2 + MT3) / 3
            @if ($comExame->contains(true))
                · EX – Exame Nacional ·
                MFED = {{ (1 - $pesoExame) * 100 }}% × MT3 + {{ $pesoExame * 100 }}% × EX
            @endif
        @endif
        @if ($registos->contains(fn ($r) => collect($r['resultados'])->contains('recurso', true)))
            · <sup>R</sup> – Nota do Exame de Recurso
        @endif
        @if ($registos->contains(fn ($r) => str_starts_with((string) ($r['resultado_anual']['motivo'] ?? ''), \App\Services\CalculadoraResultadoAnual::TRANSICAO_CONDICIONAL)))
            · (C) – Condicional, sujeito a Exame Extraordinário
        @endif
    </div>

    <table class="signatures">
        <tr>
            <td><span class="signature-line">O(a) Professor(a)</span></td>
            <td><span class="signature-line">O(a) Subdirector(a) Pedagógico(a)</span></td>
            <td><span class="signature-line">O(a) Director(a)</span></td>
        </tr>
    </table>
    <div class="footer">Emitido em {{ $emitidoEm->format('d/m/Y H:i') }}</div>
</body>
</html>