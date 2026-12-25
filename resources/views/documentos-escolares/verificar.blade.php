<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Verificar documento — {{ $escola?->nome_escola ?? 'Escola' }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #0f172a; font: 16px/1.5 system-ui, sans-serif; }
        main { max-width: 560px; margin: 24px auto; padding: 24px 20px; background: #fff; border-radius: 12px; }
        header { text-align: center; margin-bottom: 20px; }
        header img { height: 72px; }
        h1 { font-size: 1.15rem; margin: 8px 0 0; }
        header p { margin: 2px 0 0; color: #475569; }
        .estado { padding: 14px 16px; border-radius: 8px; font-weight: 600; }
        .sim { background: #dcfce7; color: #14532d; }
        .nao { background: #fee2e2; color: #7f1d1d; }
        dl { margin: 16px 0; }
        dl div { display: flex; gap: 12px; padding: 9px 0; border-bottom: 1px solid #e2e8f0; }
        dt { flex: 0 0 38%; color: #475569; }
        dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        form { display: flex; gap: 8px; margin-top: 8px; }
        input { flex: 1; min-width: 0; padding: 10px 12px; font: inherit; border: 1px solid #64748b; border-radius: 8px; text-transform: uppercase; }
        button { padding: 10px 16px; font: inherit; font-weight: 600; color: #fff; background: #1e3a8a; border: 0; border-radius: 8px; cursor: pointer; }
        .nota { color: #475569; font-size: .9rem; }
    </style>
</head>
<body>
<main>
    <header>
        <img src="{{ asset('img/insignia.jpg') }}" alt="">
        <h1>{{ $escola?->nome_escola ?? 'Instituição de ensino' }}</h1>
        <p>Verificação de documentos</p>
    </header>

    @if ($documento)
        <div class="estado sim">✔ Documento emitido por esta escola</div>
        <dl>
            @foreach ([
                'Documento' => \App\Models\DocumentoEmitido::NOMES[$documento->tipo] ?? $documento->tipo,
                'Número' => $documento->numero ? "{$documento->numero}/{$documento->ano}" : null,
                'Emitido a' => $documento->created_at->timezone('Africa/Luanda')->format('d/m/Y'),
                'Aluno(a)' => $documento->dados['nome_aluno'] ?? null,
                'Classe' => $documento->dados['classe'] ?? null,
                'Turma' => $documento->dados['turma'] ?? null,
                'Curso' => $documento->dados['curso'] ?? null,
                'Ano lectivo' => $documento->dados['ano_lectivo'] ?? null,
                'Média geral' => $documento->dados['media_geral'] ?? null,
                'Resultado' => $documento->dados['resultado'] ?? null,
                'Plataforma Nacional' => $documento->codigo_nacional,
                'Código' => $documento->codigoLegivel(),
            ] as $nome => $valor)
                @if (filled($valor))<div><dt>{{ $nome }}</dt><dd>{{ $valor }}</dd></div>@endif
            @endforeach
        </dl>
        <p class="nota">Compare estes dados com os do papel. Se algum for diferente, o documento pode ter sido alterado: contacte a escola{{ $escola?->telefone ? ' ('.$escola->telefone.')' : '' }}.</p>
    @else
        @if ($procurado)
            <div class="estado nao">✖ Não há nenhum documento desta escola com este código</div>
            <p class="nota">Confirme se copiou bem o código impresso por baixo do QR.</p>
        @else
            <p>Escreva o código impresso por baixo do QR.</p>
        @endif
        <form method="GET" action="{{ route('documentos.verificar') }}">
            <input name="codigo" aria-label="Código do documento" placeholder="XXXX-XXXX-XXXX" maxlength="20" autocomplete="off" required>
            <button>Verificar</button>
        </form>
    @endif
</main>
</body>
</html>
