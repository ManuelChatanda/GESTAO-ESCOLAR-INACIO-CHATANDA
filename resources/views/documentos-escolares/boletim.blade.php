<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 25px 30px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 9px; }
        .cabecalho { width: 100%; border-collapse: collapse; }
        .cabecalho td { vertical-align: middle; text-align: center; }
        .cabecalho .lado { width: 90px; }
        .logo { max-width: 80px; max-height: 70px; }
        .insignia { height: 62px; }
        .instituicao { font-weight: bold; text-transform: uppercase; font-size: 10px; line-height: 1.35; }
        .escola { font-size: 12px; }
        .criacao { font-size: 8px; }
        .muted { color: #64748b; font-size: 8px; }
        h1 { text-align: center; font-size: 16px; margin: 12px 0; text-transform: uppercase; }
        .details, .grades, .attendance, .signatures { width: 100%; border-collapse: collapse; margin: 10px 0; }
        .details td, .grades th, .grades td, .attendance th, .attendance td { border: 1px solid #94a3b8; padding: 5px; }
        .grades th, .attendance th { background: #e2e8f0; }
        .center { text-align: center; }
        .signatures td { width: 50%; text-align: center; padding-top: 42px; }
        .signature { border-top: 1px solid #475569; display: inline-block; width: 70%; padding-top: 5px; }
    </style>
</head>
<body>
    @include('documentos-escolares.partials.cabecalho')
    <h1>Boletim escolar — {{ $periodoLabel }}</h1>
    <table class="details">
        <tr>
            <td><strong>Aluno:</strong> {{ $aluno->nome_completo }}</td>
            <td><strong>N.º matrícula:</strong> {{ $aluno->numero_matricula }}</td>
        </tr>
        <tr>
            <td><strong>Turma / classe:</strong> {{ $turma->nome }} / {{ $turma->classe->nome ?? '—' }}</td>
            <td><strong>Ano lectivo:</strong> {{ $anoLectivo->designacao ?? '—' }}</td>
        </tr>
    </table>
    <table class="grades">
        <thead><tr><th>Disciplina</th><th class="center">Nota / classificação</th><th class="center">Situação</th><th>Apreciação</th></tr></thead>
        <tbody>
            @forelse ($disciplinas as $disciplina)
                @php($nota = $notas->get($disciplina->id))
                <tr>
                    <td>{{ $disciplina->nome }}</td>
                    <td class="center">
                        @if ($criterios['qualitativo'])
                            {{ \App\Services\CalculadoraNotas::nomeClassificacao($nota?->classificacao_qualitativa) ?? '—' }}
                        @else
                            {{ $nota?->media_final !== null ? number_format((float) $nota->media_final, 0, ',', '.') : '—' }}
                        @endif
                    </td>
                    <td class="center">{{ $nota?->situacao ? ucfirst($nota->situacao) : '—' }}</td>
                    <td>{{ $nota?->apreciacao_descritiva ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center">Não há disciplinas curriculares configuradas para esta matrícula.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p><strong>Assiduidade registada no ano lectivo:</strong>
        Presenças: {{ $presencas->get('presente', 0) }} ·
        Faltas: {{ $presencas->get('falta', 0) }} ·
        Faltas justificadas: {{ $presencas->get('falta_justificada', 0) }} ·
        Atrasos: {{ $presencas->get('atraso', 0) }}
    </p>
    <p class="muted">Emitido em {{ $emitidoEm->format('d/m/Y H:i') }}. A assiduidade corresponde aos registos do ano lectivo, não apenas ao trimestre seleccionado.</p>
    <table class="signatures"><tr>
        <td><span class="signature">O(a) Professor(a)</span></td>
        <td><span class="signature">O(a) Encarregado(a) de Educação</span></td>
    </tr></table>
</body>
</html>
