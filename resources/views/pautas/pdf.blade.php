<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <title>Pauta Final - {{ $turma->nome }}</title>
    <style>
        @page { margin: 24px 28px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 10px; }
        h1 { margin: 0 0 4px; font-size: 18px; text-align: center; text-transform: uppercase; }
        h2 { margin: 18px 0 7px; padding: 5px 7px; background: #e9eef5; font-size: 12px; }
        p { margin: 3px 0; }
        .school { text-align: center; margin-bottom: 12px; }
        .details { width: 100%; border-collapse: collapse; margin: 12px 0; }
        .details td { padding: 4px 6px; border: 1px solid #8793a5; }
        .grades { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .grades th, .grades td { border: 1px solid #687386; padding: 4px 3px; text-align: center; }
        .grades th { background: #dbe3ee; font-weight: bold; }
        .grades thead { display: table-header-group; }
        .grades .student { width: 27%; text-align: left; }
        .grades .number { width: 6%; }
        .grades .name { text-align: left; }
        .small { font-size: 8px; color: #4b5563; }
        .notice { margin-top: 9px; font-size: 8px; color: #4b5563; }
        .signatures { width: 100%; margin-top: 28px; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; padding-top: 25px; }
        .signature-line { border-top: 1px solid #555; display: inline-block; width: 75%; padding-top: 4px; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    <div class="school">
        <h1>Pauta Final</h1>
        <p><strong>{{ config('app.name', 'Instituição de Ensino') }}</strong></p>
        <p>República de Angola · Ministério da Educação</p>
    </div>

    <table class="details">
        <tr>
            <td><strong>Ano lectivo:</strong> {{ $turma->anoLectivo->designacao ?? '—' }}</td>
            <td><strong>Classe:</strong> {{ $turma->classe->nome ?? '—' }}</td>
            <td><strong>Turma:</strong> {{ $turma->nome }}</td>
            <td><strong>Curso:</strong> {{ $turma->curso->nome ?? '—' }}</td>
        </tr>
        <tr>
            <td colspan="2"><strong>Nível:</strong> {{ $turma->classe->nivelEnsino->nome ?? '—' }}</td>
            <td colspan="2"><strong>Emitida em:</strong> {{ $emitidoEm->format('d/m/Y H:i') }}</td>
        </tr>
    </table>

    @foreach ($disciplinas as $disciplina)
        <h2>Disciplina: {{ $disciplina->nome }}@if($disciplina->codigo) ({{ $disciplina->codigo }})@endif</h2>
        <table class="grades">
            <thead>
                <tr>
                    <th colspan="{{ $criterios['qualitativo'] ? 5 : 9 }}">
                        {{ $disciplina->nome }} · {{ $turma->classe->nome ?? 'Classe' }} · Turma {{ $turma->nome }}
                    </th>
                </tr>
                <tr>
                    <th class="number">N.º</th>
                    <th class="student">Nome do aluno</th>
                    @foreach ($periodos as $periodo => $rotulo)
                        <th>{{ $rotulo }}<br><span class="small">{{ $criterios['qualitativo'] ? 'Classificação' : 'Média (' . $criterios['escala'] . ')' }}</span></th>
                        @unless($criterios['qualitativo'])
                            <th>{{ $rotulo }}<br><span class="small">Exame ({{ $criterios['escala'] }})</span></th>
                        @endunless
                    @endforeach
                    @unless($criterios['qualitativo'])
                        <th>Média dos<br>trimestres</th>
                    @endunless
                </tr>
            </thead>
            <tbody>
                @forelse ($registos as $registo)
                    @php($resultado = $registo['resultados'][$disciplina->id])
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="name">
                            {{ $registo['aluno']->nome_completo }}
                            <div class="small">{{ $registo['aluno']->numero_matricula }}</div>
                        </td>
                        @foreach ($resultado['trimestres'] as $trimestre)
                            @if ($criterios['qualitativo'])
                                <td>
                                    {{ $trimestre['classificacao'] ? \App\Services\CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS[$trimestre['classificacao']] : '—' }}
                                    @if ($trimestre['apreciacao'])
                                        <div class="small">{{ $trimestre['apreciacao'] }}</div>
                                    @endif
                                </td>
                            @else
                                <td>{{ $trimestre['media'] !== null ? number_format((float) $trimestre['media'], 0, ',', '.') : '—' }}</td>
                                <td>{{ $trimestre['exame'] !== null ? number_format((float) $trimestre['exame'], 2, ',', '.') : '—' }}</td>
                            @endif
                        @endforeach
                        @unless($criterios['qualitativo'])
                            <td>
                                {{ $resultado['media_anual'] !== null ? number_format((float) $resultado['media_anual'], 0, ',', '.') : '—' }}
                            </td>
                        @endunless
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $criterios['qualitativo'] ? 5 : 9 }}">Sem alunos com matrícula activa nesta turma.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        @unless($criterios['qualitativo'])
            <p class="notice">
                A média dos trimestres é a média aritmética simples das três médias trimestrais, arredondada à unidade,
                e só é apresentada quando os três resultados estiverem disponíveis. É um consolidado informativo;
                a situação de transição/progressão não é determinada por esta tabela.
            </p>
        @endunless
        @if (! $loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach

    @if ($disciplinas->isEmpty())
        <p>Não existem disciplinas curriculares para esta turma.</p>
    @endif

    <table class="signatures">
        <tr>
            <td><span class="signature-line">O(a) Director(a)</span></td>
            <td><span class="signature-line">O(a) Responsável pela Pauta</span></td>
        </tr>
    </table>
</body>
</html>
