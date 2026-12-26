<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Pauta Geral - {{ $turma->nome }}</title>
    <style>
        @page { margin: 9mm 10mm 11mm; }
        body { font-family: Helvetica, Arial, sans-serif; color: #000; font-size: 9pt; line-height: 1.1; }
        table { border-collapse: collapse; }
        .topo { width: 100%; }
        .topo td { vertical-align: top; text-align: center; padding: 0; }
        .topo .lado { width: 85mm; font-size: 9pt; }
        .visto { line-height: 1.5; padding-top: 5mm; }
        .visto .linha { width: 65mm; margin: 9mm auto 1mm; border-top: 0.6pt solid #000; }
        .logo { max-width: 32mm; max-height: 26mm; margin-top: 5mm; }
        .crest { height: 20mm; margin-bottom: 1mm; }
        .instituicao { font-weight: bold; text-transform: uppercase; font-size: 10.5pt; line-height: 1.25; }
        .title { margin: 3mm 0 2.5mm; text-align: center; font-size: 17pt; font-weight: bold; }
        .details { width: 100%; margin-bottom: 2mm; }
        .details td { padding: 0; font-size: 11pt; text-align: center; }
        .grades { width: 100%; table-layout: fixed; border: 1.2pt solid #000; }
        .grades th, .grades td { border: 0.5pt solid #000; padding: 0 0.3mm; text-align: center; vertical-align: middle; }
        .grades th { background: #e4e9f1; font-size: 7.5pt; padding: 1mm 0.3mm; }
        .grades th.grade { padding: 0.8mm 0; font-size: 6pt; }
        .grades tr { page-break-inside: avoid; }
        .grades thead { display: table-header-group; }
        .grades .number { width: 2.2%; }
        .grades .student { width: 17%; text-align: left; padding-left: 1mm; }
        .grades td.student { white-space: nowrap; }
        .grades .sexo { width: 1.8%; }
        .grades .result { width: 6.5%; }
        .grades td.result { font-size: 7.5pt; font-weight: bold; }
        .grades .inicio { border-left: 1.2pt solid #000; }
        /* Cores do artigo 37.º do Decreto Executivo n.º 106/26: azul nas positivas, vermelho e negrito nas negativas. */
        .negative { color: #c00000; font-weight: bold; }
        .positive { color: #0b3d91; }
        .grades td.final { background: #eef1f6; font-weight: bold; }
        .legend { margin-top: 1.5mm; font-size: 7.5pt; }
        .pending { color: #8a5700; }
        .fim { width: 100%; margin-top: 4mm; page-break-inside: avoid; }
        .fim > tbody > tr > td { vertical-align: top; }
        .estatistica { width: 100mm; }
        .estatistica th, .estatistica td { border: 0.5pt solid #000; padding: 0.8mm 1.5mm; text-align: center; font-size: 8.5pt; }
        .estatistica th { background: #e4e9f1; }
        .estatistica .rotulo { text-align: left; }
        .assinaturas { width: 100%; }
        .assinaturas td { width: 50%; vertical-align: top; text-align: center; font-size: 10pt; }
        .assinaturas .linha { width: 75mm; margin: 11mm auto 1mm; border-top: 0.6pt solid #000; }
        .local { text-align: center; font-size: 10pt; margin-bottom: 4mm; }
        .rodape { position: fixed; bottom: -6mm; left: 0; right: 0; text-align: right; font-size: 7pt; color: #444; }
        .rodape .pagina:after { content: counter(page); }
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
        $larguraColuna = 72.5 / $totalColunas;
        $tamanhoLetra = $totalColunas > 64 ? 6.5 : ($totalColunas > 52 ? 7.5 : 8.5);
        // A altura das linhas enche a folha com turmas pequenas e aperta para as de 40 alunos caberem numa só.
        // Acima disso, alarga-se: a segunda folha leva alunos, e não só as assinaturas.
        $alturaLinha = $registos->count() > 40 ? 6 : round(min(7, 154 / max(1, $registos->count())), 2);
        // Os nomes compridos encolhem em vez de ocuparem duas linhas.
        $letraDoNome = fn ($nome) => round(min(9, max(5.5, 9 * 38 / max(1, mb_strlen((string) $nome)))), 1);
        $primario = $ordemClasse > 0 && $ordemClasse <= 6;
        $pesoExame = \App\Services\CalculadoraResultadoAnual::pesoExame($ordemClasse);
    @endphp
    <div class="rodape">Emitida a {{ $emitidoEm->format('d/m/Y H:i') }} · Página <span class="pagina"></span></div>

    <table class="topo">
        <tr>
            <td class="lado visto">
                <strong>VISTO</strong><br>O(A) Director(a)
                <div class="linha"></div>
                {{ $escola?->nome_director }}
                <div>Data: ____/____/________</div>
            </td>
            <td>
                @if (!empty($brasaoBase64))
                    <img class="crest" src="{{ $brasaoBase64 }}" alt="Insígnia da República de Angola">
                @endif
                <div class="instituicao">
                    <div>República de Angola</div>
                    <div>Ministério da Educação</div>
                    <div>{{ $escola?->governo_provincial ?: 'Governo Provincial de Luanda' }}</div>
                    <div>{{ $escola?->nome_escola }}</div>
                </div>
            </td>
            <td class="lado">
                @if (!empty($logoBase64))<img class="logo" src="{{ $logoBase64 }}" alt="Logótipo da escola">@endif
            </td>
        </tr>
    </table>

    <div class="title">PAUTA GERAL DE APROVEITAMENTO</div>

    <table class="details">
        <tr>
            <td>Classe: <strong>{{ $turma->classe?->nome ?? '—' }}</strong></td>
            <td>Turma: <strong>{{ $turma->nome }}</strong></td>
            <td>Período: <strong>{{ $turma->turno ?? '—' }}</strong></td>
            @if ($turma->curso)<td>Curso: <strong>{{ $turma->curso->nome }}</strong></td>@endif
            <td>Ano lectivo: <strong>{{ $turma->anoLectivo?->designacao ?? '—' }}</strong></td>
        </tr>
    </table>

    <table class="grades" style="font-size: {{ $tamanhoLetra }}pt;">
        <thead>
            <tr>
                <th rowspan="2" class="number">N.º</th>
                <th rowspan="2" class="student">NOME COMPLETO</th>
                <th rowspan="2" class="sexo">SX</th>
                @foreach ($disciplinas as $disciplina)
                    <th class="inicio" colspan="{{ $comExame[$disciplina->id] ? 5 : 4 }}" style="width: {{ round($larguraColuna * ($comExame[$disciplina->id] ? 5 : 4), 3) }}%;">{{ $disciplina->nome }}</th>
                @endforeach
                <th rowspan="2" class="result inicio">RESULTADO<br>FINAL</th>
            </tr>
            <tr>
                @foreach ($disciplinas as $disciplina)
                    <th class="grade inicio">MT1</th>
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
                    <td style="height: {{ $alturaLinha }}mm;">{{ $loop->iteration }}</td>
                    <td class="student" style="font-size: {{ $letraDoNome($registo['aluno']?->nome_completo) }}pt;">{{ $registo['aluno']?->nome_completo ?? '—' }}</td>
                    <td>{{ $registo['aluno']?->sexo ?? '—' }}</td>
                    @foreach ($disciplinas as $disciplina)
                        @php($resultadoDisciplina = $registo['resultados'][$disciplina->id] ?? null)
                        @foreach (['1_trimestre', '2_trimestre', '3_trimestre'] as $periodo)
                            @php($trimestre = $resultadoDisciplina['trimestres'][$periodo] ?? null)
                            @php($valor = $criterios['qualitativo'] ? ($trimestre['classificacao'] ?? null) : ($trimestre['media'] ?? null))
                            <td class="{{ $loop->first ? 'inicio ' : '' }}{{ $corNota($valor) }}">{{ $formatar($valor) }}</td>
                        @endforeach
                        @if ($comExame[$disciplina->id])
                            @php($exame = $resultadoDisciplina['exame'] ?? null)
                            <td class="{{ $corNota($exame) }}">{{ $exame === null ? '—' : rtrim(rtrim(number_format((float) $exame, 2, ',', ''), '0'), ',') }}</td>
                        @endif
                        @php($final = $criterios['qualitativo'] ? ($resultadoDisciplina['classificacao_anual'] ?? null) : ($resultadoDisciplina['media_anual'] ?? null))
                        <td class="final {{ $corNota($final) }}">{{ $formatar($final) }}@if ($resultadoDisciplina['recurso'] ?? false)<sup>R</sup>@endif</td>
                    @endforeach
                    <td class="result inicio {{ $resultadoClasse }}">
                        {{ $resultadoLabel }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 4 + ($disciplinas->count() * 4) + $comExame->filter()->count() }}">Não há matrículas activas nesta turma.</td>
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

    <table class="fim">
        <tr>
            <td style="width: 112mm;">
                <table class="estatistica">
                    <tr><th class="rotulo">Estatística</th><th>M</th><th>F</th><th>MF</th><th>%</th></tr>
                    @foreach ($estatistica as $rotulo => $linha)
                        <tr>
                            <td class="rotulo">{{ $rotulo }}</td>
                            <td>{{ $linha['M'] }}</td>
                            <td>{{ $linha['F'] }}</td>
                            <td><strong>{{ $linha['MF'] }}</strong></td>
                            <td>{{ $linha['percentagem'] === null ? '—' : number_format($linha['percentagem'], 1, ',', '.').'%' }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
            <td>
                <div class="local">{{ \App\Services\DocumentoOficial::local($escola) }}, aos {{ \App\Services\Modelos\CamposDocumento::extenso($emitidoEm) }}.</div>
                <table class="assinaturas">
                    <tr>
                        <td>
                            {{ $primario ? 'O(A) Professor(a) Titular de Turma' : 'O(A) Director(a) de Turma' }}
                            <div class="linha"></div>
                        </td>
                        <td>
                            O(A) Subdirector(a) Pedagógico(a)
                            <div class="linha"></div>
                            {{ $escola?->nome_subdirector }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>