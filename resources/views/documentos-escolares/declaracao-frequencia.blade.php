<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Declaração de frequência</title>
    @include('documentos-escolares.partials.estilo')
    <style>
        h1 { margin: 18mm 0 14mm; }
        p { line-height: 1.9; font-size: 13pt; margin-bottom: 6mm; }
        .plano { font-size: 12pt; line-height: 1.5; }
        .data { margin-top: 14mm; }
        .assinatura { margin-top: 12mm; }
    </style>
</head>
<body>
    @php($o = $aluno->sexo === 'F' ? 'a' : 'o')
    @include('documentos-escolares.partials.rodape')
    @include('documentos-escolares.partials.cabecalho')
    <h1>Declaração n.º {{ \App\Models\DocumentoEmitido::numeroImpresso($registo ?? null, $emitidoEm->year) }}</h1>
    <p>
        Para os devidos efeitos, declara-se que @include('documentos-escolares.partials.identificacao')
        {{ $matricula->estado === 'ativa' ? "está matriculad{$o}" : "esteve matriculad{$o}" }} nesta instituição com o n.º
        <strong>{{ $aluno->numero_matricula }}</strong>, na <strong>{{ $turma->classe->nome ?? '—' }}</strong>,
        turma <strong>{{ $turma->nome }}</strong>@if ($turma->curso), curso de <strong>{{ $turma->curso->nome }}</strong>@endif{{ '' }}@if ($turma->turno), período: <strong>{{ $turma->turno }}</strong>@endif,
        no ano lectivo de <strong>{{ $anoLectivo->designacao ?? '—' }}</strong>.
    </p>
    @include('documentos-escolares.partials.plano')
    <p>
        Por ser verdade e me ter sido solicitada, mandei passar a presente declaração, sem indicação de notas, que vai por mim
        assinada e autenticada com o carimbo em uso nesta instituição.
    </p>
    @include('documentos-escolares.partials.fecho')
</body>
</html>
