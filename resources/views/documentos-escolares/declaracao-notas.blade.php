<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 35px 42px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 11px; }
        .header { text-align: center; border-bottom: 1px solid #94a3b8; padding-bottom: 10px; margin-bottom: 26px; }
        .logo { max-width: 90px; max-height: 55px; margin-bottom: 6px; }
        .escola { font-size: 16px; font-weight: bold; text-transform: uppercase; }
        .muted { color: #64748b; font-size: 9px; }
        h1 { text-align: center; font-size: 17px; margin: 22px 0; text-transform: uppercase; }
        p { line-height: 1.8; text-align: justify; }
        table { width: 100%; border-collapse: collapse; margin: 18px 0; }
        th, td { border: 1px solid #94a3b8; padding: 7px; }
        th { background: #e2e8f0; text-align: left; }
        .center { text-align: center; }
        .date { margin-top: 30px; text-align: right; }
        .signature { width: 42%; border-top: 1px solid #475569; margin: 65px auto 0; padding-top: 6px; text-align: center; }
    </style>
</head>
<body>
    @include('documentos-escolares.partials.cabecalho')
    <h1>Declaração de notas</h1>
    <p>
        Para os devidos efeitos, declara-se que <strong>{{ $aluno->nome_completo }}</strong>,
        titular do número de matrícula <strong>{{ $aluno->numero_matricula }}</strong>, está matriculado(a)
        na turma <strong>{{ $turma->nome }}</strong>, classe <strong>{{ $turma->classe->nome ?? '—' }}</strong>,
        no ano lectivo <strong>{{ $anoLectivo->designacao ?? '—' }}</strong>.
        Apresentam-se abaixo as avaliações registadas em cada trimestre do ano lectivo.
    </p>
    <table>
        <thead>
            <tr>
                <th>Disciplina</th>
                @foreach ($periodos as $rotulo)
                    <th class="center">{{ $rotulo }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($disciplinas as $disciplina)
                <tr>
                    <td>{{ $disciplina->nome }}</td>
                    @foreach ($periodos as $periodo => $rotulo)
                        @php($nota = $notas->get($periodo)?->get($disciplina->id))
                        <td class="center">
                            @if ($criterios['qualitativo'])
                                {{ \App\Services\CalculadoraNotas::nomeClassificacao($nota?->classificacao_qualitativa) ?? '—' }}
                            @else
                                {{ $nota?->media_final !== null ? number_format((float) $nota->media_final, 0, ',', '.') : '—' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ 1 + count($periodos) }}" class="center">Não há disciplinas curriculares configuradas para esta matrícula.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="muted">Documento gerado em {{ $emitidoEm->format('d/m/Y H:i') }}. A emissão reflecte os dados registados no sistema.</p>
    <div class="date">{{ $emitidoEm->translatedFormat('d \d\e F \d\e Y') }}</div>
    <div class="signature">A Direcção / Secretaria</div>
</body>
</html>
