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
        .grades { width: 100%; border-collapse: collapse; table-layout: auto; }
        .grades th, .grades td { border: 1px solid #000; padding: 3px 2px; text-align: center; }
        .grades th { background: #f0f0f0; font-size: 7px; }
        .grades thead { display: table-header-group; }
        .grades .number { width: 22px; }
        .grades .student { min-width: 130px; text-align: left; }
        .grades .grade { min-width: 25px; }
        .grades .result { min-width: 55px; }
        .negative { color: #d32f2f; font-weight: bold; }
        .positive { color: #1565c0; font-weight: bold; }
        .pending { color: #8a5700; }
        .signatures { width: 100%; margin-top: 35px; border-collapse: collapse; }
        .signatures td { width: 33.3%; padding-top: 28px; text-align: center; font-size: 9px; }
        .signature-line { display: inline-block; width: 80%; padding-top: 4px; border-top: 1px solid #000; }
        .footer { margin-top: 10px; text-align: right; font-size: 7px; }
    </style>
</head>
<body>
    <div class="header">
        @if (!empty($brasaoBase64))
            <img class="crest" src="{{ $brasaoBase64 }}" alt="Brasão da República de Angola">
        @endif
        <div class="institution">República de Angola</div>
        <div class="institution">Governo Provincial da Educação</div>
        @if ($escola?->nome_escola)
            <div class="institution">{{ $escola->nome_escola }}</div>
        @endif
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

    <table class="grades">
        <thead>
            <tr>
                <th rowspan="2" class="number">N.º</th>
                <th rowspan="2" class="student">NOME COMPLETO</th>
                @foreach ($disciplinas as $disciplina)
                    <th colspan="4">{{ $disciplina->nome }}</th>
                @endforeach
                <th rowspan="2" class="result">RESULTADO FINAL</th>
            </tr>
            <tr>
                @foreach ($disciplinas as $disciplina)
                    <th class="grade">MT1</th>
                    <th class="grade">MT2</th>
                    <th class="grade">T3</th>
                    <th class="grade">MFD</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($registos as $registo)
                @php
                    $resultadoAnual = $registo['resultado_anual'];
                    $resultadoCodigo = $resultadoAnual['resultado'] ?? 'pendente';
                    $resultadoLabel = match ($resultadoCodigo) {
                        'transita', 'conclui' => 'TRANSITA',
                        'repete' => 'N/TRANSITA',
                        'pendente' => 'Pendente',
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
                            @php($valor = $criterios['qualitativo']
                                ? \App\Services\CalculadoraNotas::nomeClassificacao($trimestre['classificacao'] ?? null)
                                : ($trimestre['media'] ?? null))
                            @php($corNota = !$criterios['qualitativo'] && $valor !== null && $criterios['maximo'] === 20
                                ? ((float) $valor < 10 ? 'negative' : 'positive')
                                : '')
                            <td class="{{ $corNota }}">
                                @if ($valor !== null)
                                    {{ $criterios['qualitativo'] ? $valor : number_format((float) $valor, 0, ',', '.') }}
                                @else
                                    —
                                @endif
                            </td>
                        @endforeach
                        @php($valorAnual = $criterios['qualitativo']
                            ? \App\Services\CalculadoraNotas::nomeClassificacao($resultadoDisciplina['classificacao_anual'] ?? null)
                            : ($resultadoDisciplina['media_anual'] ?? null))
                        @php($corAnual = !$criterios['qualitativo'] && $valorAnual !== null && $criterios['maximo'] === 20
                            ? ((float) $valorAnual < 10 ? 'negative' : 'positive')
                            : '')
                        <td class="{{ $corAnual }}">
                            @if ($valorAnual !== null)
                                {{ $criterios['qualitativo'] ? $valorAnual : number_format((float) $valorAnual, 0, ',', '.') }}
                            @else
                                —
                            @endif
                        </td>
                    @endforeach
                    <td class="{{ $resultadoClasse }}">
                        {{ $resultadoLabel }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 3 + ($disciplinas->count() * 4) }}">Não há matrículas activas nesta turma.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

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