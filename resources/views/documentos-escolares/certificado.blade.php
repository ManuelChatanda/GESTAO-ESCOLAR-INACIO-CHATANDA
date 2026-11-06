<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 45px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 13px; }
        .certificate { border: 5px double #334155; min-height: 680px; padding: 36px 48px; text-align: center; }
        .logo { max-width: 100px; max-height: 60px; margin-bottom: 8px; }
        .escola { font-size: 17px; font-weight: bold; text-transform: uppercase; }
        .muted { color: #64748b; font-size: 10px; }
        h1 { font-size: 25px; margin: 50px 0 38px; text-transform: uppercase; letter-spacing: 2px; }
        p { line-height: 2; text-align: justify; }
        .nome { font-size: 20px; font-weight: bold; text-align: center; margin: 28px 0; }
        .date { margin-top: 42px; text-align: right; }
        .signature { width: 40%; border-top: 1px solid #475569; margin: 70px auto 0; padding-top: 7px; }
    </style>
</head>
<body>
    <div class="certificate">
        @if ($logoBase64)
            <img class="logo" src="{{ $logoBase64 }}" alt="Logótipo da escola">
        @endif
        <div class="escola">{{ $escola->nome_escola ?? 'Instituição de ensino' }}</div>
        @if ($escola?->nif)<div class="muted">NIF: {{ $escola->nif }}</div>@endif
        @if ($escola?->endereco)<div class="muted">{{ $escola->endereco }}</div>@endif
        @if ($escola?->telefone || $escola?->email)
            <div class="muted">
                @if ($escola?->telefone)Telefone: {{ $escola->telefone }}@endif
                @if ($escola?->telefone && $escola?->email) · @endif
                @if ($escola?->email){{ $escola->email }}@endif
            </div>
        @endif
        <h1>Certificado de conclusão</h1>
        <p>Certifica-se que</p>
        <div class="nome">{{ $aluno->nome_completo }}</div>
        <p>
            concluiu o ciclo de estudos correspondente à classe
            <strong>{{ $turma->classe->nome ?? '—' }}</strong>, no ano lectivo
            <strong>{{ $anoLectivo->designacao ?? '—' }}</strong>, conforme resultado anual confirmado
            pela Direcção.
        </p>
        <p class="muted">N.º de matrícula: {{ $aluno->numero_matricula }} · Emitido em {{ $emitidoEm->format('d/m/Y') }}</p>
        <div class="date">{{ $emitidoEm->translatedFormat('d \d\e F \d\e Y') }}</div>
        <div class="signature">A Direcção</div>
    </div>
</body>
</html>
