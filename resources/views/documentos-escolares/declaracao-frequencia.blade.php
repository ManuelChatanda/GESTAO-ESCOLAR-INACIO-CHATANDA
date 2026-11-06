<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 40px 48px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 12px; }
        .header { text-align: center; border-bottom: 1px solid #94a3b8; padding-bottom: 12px; margin-bottom: 32px; }
        .logo { max-width: 100px; max-height: 60px; margin-bottom: 6px; }
        .escola { font-size: 17px; font-weight: bold; text-transform: uppercase; }
        .muted { color: #64748b; font-size: 9px; }
        h1 { text-align: center; font-size: 18px; margin: 28px 0; text-transform: uppercase; }
        p { line-height: 2; text-align: justify; }
        .date { margin-top: 42px; text-align: right; }
        .signature { width: 42%; border-top: 1px solid #475569; margin: 80px auto 0; padding-top: 7px; text-align: center; }
    </style>
</head>
<body>
    @include('documentos-escolares.partials.cabecalho')
    <h1>Declaração de frequência</h1>
    <p>
        Para os devidos efeitos, declara-se que <strong>{{ $aluno->nome_completo }}</strong>,
        titular do número de matrícula <strong>{{ $aluno->numero_matricula }}</strong>,
        {{ $matricula->estado === 'ativa' ? 'se encontra matriculado(a)' : 'esteve matriculado(a)' }}
        nesta instituição, na turma <strong>{{ $turma->nome }}</strong>,
        classe <strong>{{ $turma->classe->nome ?? '—' }}</strong>, durante o ano lectivo
        <strong>{{ $anoLectivo->designacao ?? '—' }}</strong>.
    </p>
    <p>Esta declaração é emitida a pedido do(a) interessado(a), sem indicação de notas ou classificações.</p>
    <p class="muted">Documento gerado em {{ $emitidoEm->format('d/m/Y H:i') }}.</p>
    <div class="date">{{ $emitidoEm->translatedFormat('d \d\e F \d\e Y') }}</div>
    <div class="signature">A Direcção / Secretaria</div>
</body>
</html>
