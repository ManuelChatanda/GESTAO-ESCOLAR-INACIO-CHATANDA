<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Mini-Pauta - {{ $turma->nome ?? '' }} - {{ $disciplina->nome ?? '' }}</title>
    <style>
        @page { margin: 15px 20px; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; color: #000; font-size: 9px; background-color: #ffffff !important; }
        .header { text-align: center; margin-bottom: 15px; }
        .crest { display: block; width: 60px; height: auto; margin: 0 auto 5px; }
        .institution h1 { margin: 0; font-size: 12px; font-weight: bold; text-transform: uppercase; }
        .title { text-align: center; margin: 15px 0 10px; }
        .title h2 { margin: 0; color: #d32f2f; font-size: 16px; text-transform: uppercase; font-weight: bold; }
        .details { width: 100%; border-collapse: collapse; margin-bottom: 5px; border: none; }
        .details td { border: none; padding: 2px 5px; font-size: 11px; font-weight: bold; }
        .grades { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 5px; }
        .grades th, .grades td { border: 1px solid #000 !important; padding: 3px 2px; text-align: center; color: #000 !important; }
        .bg-yellow { background-color: #fce205 !important; }
        .bg-white  { background-color: #ffffff !important; }
        .grades th { font-size: 9px; font-weight: bold; text-transform: uppercase; }
        .grades thead { display: table-header-group; }
        .grades .number { width: 4%; }
        .grades .name { width: 25%; text-align: left; padding-left: 5px; font-family: Arial, Helvetica, sans-serif !important; }
        .grades .note { width: 5%; }
        .grades .mfd { width: 6%; }
        .grades .observation { width: 15%; text-align: left; }
        .negative { color: #d32f2f !important; font-weight: bold; }
        .positive { color: #2e7d32 !important; font-weight: bold; }
        .grades td.nota-negativa { color: #d32f2f !important; font-weight: bold; }
        .grades td.nota-positiva { color: #1565c0 !important; font-weight: bold; }
        .signatures { width: 100%; margin-top: 40px; border-collapse: collapse; }
        .signatures td { width: 33.3%; text-align: center; padding-top: 30px; font-size: 10px; }
        .signature-line { border-top: 1px solid #000; display: inline-block; width: 80%; padding-top: 4px; }
        .regra-aviso { margin-top: 6px; font-size: 8px; color: #555; text-align: right; font-style: italic; }
    </style>
</head>
<body>
    @php
        $nomeClasse    = $turma->classe->nome ?? '';
        $ordemClasse   = (int) ($turma->classe->ordem ?? 0);
        $isClasseExame = (bool) preg_match('/(^|\D)(6|9|12)\s*[ªa]/u', $nomeClasse)
                         || in_array($ordemClasse, [6, 9, 12], true);
        $is12Classe    = (bool) preg_match('/(^|\D)12\s*[ªa]/u', $nomeClasse) || $ordemClasse === 12;
        $pesoExame     = $is12Classe ? 0.5 : 0.4;
        $pesoMT3       = 1 - $pesoExame;
        $rotuloRegra   = $isClasseExame
            ? sprintf('Classe de exame — MFED = %d%% × MT3 + %d%% × Exame Nacional', $pesoMT3 * 100, $pesoExame * 100)
            : 'Classe de transição — MFD = média das médias trimestrais';

        // MFD/MFED só no 3º trimestre
        $mostrarMfd = $periodo === '3_trimestre';
    @endphp

    <div class="header">
        @if (!empty($brasaoBase64))
            <div><img class="crest" src="{{ $brasaoBase64 }}" alt="Brasão"></div>
        @endif
        <div class="institution">
            <h1>REPÚBLICA DE ANGOLA</h1>
            <h1>GOVERNO PROVINCIAL DE LUANDA</h1>
            <h1>GABINETE PROVINCIAL DA EDUCAÇÃO</h1>
        </div>
    </div>

    <div class="title"><h2>MINI-PAUTA — {{ $periodoLabel }}</h2></div>

    <table class="details">
        <tr>
            <td style="text-align: left;">DISCIPLINA: <span style="text-transform: uppercase;">{{ $disciplina->nome ?? '________' }}</span></td>
            <td style="text-align: center;">CLASSE: {{ $turma->classe->nome ?? '___' }}</td>
            <td style="text-align: center;">TURMA: {{ $turma->nome ?? '___' }}</td>
            <td style="text-align: center;">PERÍODO: {{ $turma->turno ?? '—' }}</td>
            <td style="text-align: right;">ANO LECTIVO: {{ $turma->anoLectivo->designacao ?? '____' }}</td>
        </tr>
        {{-- ✅ NOVO: Linha do Professor --}}
        <tr>
            <td colspan="5" style="text-align: left; padding-top: 5px;">
                PROFESSOR(A): <span style="text-transform: uppercase;">{{ $professor->name ?? '_________________________________' }}</span>
            </td>
        </tr>
    </table>

    <table class="grades">
        <thead>
            <tr>
                <th rowspan="2" class="number bg-white">Nº</th>
                <th rowspan="2" class="name bg-white">NOME COMPLETO</th>
                <th colspan="4" class="bg-yellow">1º TRIMESTRE</th>
                <th colspan="4" class="bg-yellow">2º TRIMESTRE</th>
                <th colspan="4" class="bg-yellow">3º TRIMESTRE</th>
                <th rowspan="2" class="mfd bg-yellow">{{ $isClasseExame ? 'MFED' : 'MFD' }}</th>
                <th rowspan="2" class="observation bg-yellow">OBSERVAÇÃO</th>
            </tr>
            <tr>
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
                    $notasMatricula  = $notas->get($matricula->id, collect());
                    $classeCorNota   = fn ($valor) => $criterios['maximo'] === 20 && $valor !== null
                        ? ((float) $valor < 10 ? 'nota-negativa' : 'nota-positiva')
                        : '';
                    $notaSelecionada = $notasMatricula->get($periodo);

                    // ---- MFD / MFED (apenas no 3º trimestre) ----
                    $mfdLabel = null;
                    $mfd = null;

                    if ($mostrarMfd) {
                        if ($criterios['qualitativo']) {
                            $mfdClassif = $notaSelecionada?->classificacao_qualitativa;
                            $mfdLabel   = $mfdClassif ? \App\Services\CalculadoraNotas::nomeClassificacao($mfdClassif) : null;
                            $mfd        = $mfdClassif;
                        } elseif ($isClasseExame) {
                            $mt3   = $notasMatricula->get('3_trimestre')?->media_final;
                            $exame = $notasMatricula->get('3_trimestre')?->exame;

                            if ($mt3 !== null && $exame !== null) {
                                $mfd      = $pesoMT3 * (float) $mt3 + $pesoExame * (float) $exame;
                                $mfdLabel = number_format($mfd, 0, ',', '.');
                            }
                        } else {
                            $medias = collect($periodos)
                                ->map(fn ($_, $p) => $notasMatricula->get($p)?->media_final)
                                ->filter(fn ($v) => $v !== null && $v !== '');
                            if ($medias->count() === 3) {
                                $mfd = $medias->avg();
                                $mfdLabel = number_format((float) $mfd, 0, ',', '.');
                            }
                        }
                    }
                @endphp

                <tr>
                    <td class="bg-white">{{ $loop->iteration }}.</td>
                    <td class="name bg-white">{{ $matricula->aluno->nome_completo }}</td>

                    @foreach ($periodos as $periodoColuna => $rotulo)
                        @php
                            $notaTrimestre = $notasMatricula->get($periodoColuna);
                            $isQualitativo = $notaTrimestre && $criterios['qualitativo'];
                            $situacaoTrimestre = $isQualitativo
                                ? app(\App\Services\CalculadoraNotas::class)->situacaoQualitativa($notaTrimestre->classificacao_qualitativa)
                                : null;
                        @endphp

                        @if (!$notaTrimestre)
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        @elseif ($isQualitativo)
                            <td>{{ \App\Services\CalculadoraNotas::nomeClassificacao($notaTrimestre->mac_qualitativa) ?: '—' }}</td>
                            <td>{{ \App\Services\CalculadoraNotas::nomeClassificacao($notaTrimestre->prova_professor_qualitativa) ?: '—' }}</td>
                            <td>{{ \App\Services\CalculadoraNotas::nomeClassificacao($notaTrimestre->prova_trimestral_qualitativa) ?: '—' }}</td>
                            <td class="{{ $situacaoTrimestre === 'reprovado' ? 'negative' : ($situacaoTrimestre === 'aprovado' ? 'positive' : '') }}">
                                {{ \App\Services\CalculadoraNotas::nomeClassificacao($notaTrimestre->classificacao_qualitativa) ?: '—' }}
                            </td>
                        @else
                            <td class="{{ $classeCorNota($notaTrimestre->mac) }}">{{ $notaTrimestre->mac ?? '—' }}</td>
                            <td class="{{ $classeCorNota($notaTrimestre->prova_professor) }}">{{ $notaTrimestre->prova_professor ?? '—' }}</td>
                            <td class="{{ $classeCorNota($notaTrimestre->prova_trimestral) }}">{{ $notaTrimestre->prova_trimestral ?? '—' }}</td>
                            <td class="{{ $classeCorNota($notaTrimestre->media_final) }}">
                                {{ $notaTrimestre->media_final !== null ? number_format((float) $notaTrimestre->media_final, 0, ',', '.') : '—' }}
                            </td>
                        @endif
                    @endforeach

                    <td class="{{ $mostrarMfd && !$criterios['qualitativo'] ? $classeCorNota($mfd) : '' }}">{{ $mfdLabel ?? '—' }}</td>
                    <td class="observation">{{ $notaSelecionada?->apreciacao_descritiva ?? '' }}</td>
                </tr>
            @empty
                <tr><td colspan="17" class="bg-white">Não há matrículas activas nesta turma.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="signatures">
        <tr>
            {{-- ✅ NOVO: Assinatura pré-preenchida com o nome do professor --}}
            <td>
                <span class="signature-line">
                    {{ $professor->name ?? 'O(a) Professor(a)' }}
                </span>
            </td>
            <td><span class="signature-line">O(a) Subdirector(a) Pedagógico(a)</span></td>
            <td><span class="signature-line">O(a) Director(a)</span></td>
        </tr>
    </table>

    <div class="regra-aviso">{{ $rotuloRegra }}</div>
</body>
</html>