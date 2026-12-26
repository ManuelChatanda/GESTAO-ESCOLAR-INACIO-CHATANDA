<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Certificado</title>
    @include('documentos-escolares.partials.estilo')
    <style>
        @page { margin: 17mm 22mm 20mm; }
        .moldura { position: fixed; top: -8mm; bottom: -11mm; left: -12mm; right: -12mm; border: 2.5pt double #1f3f77; }
        .rodape { bottom: -7mm; border-top: 0; }
        h1 { font-size: 22pt; letter-spacing: 2pt; text-decoration: none; margin: 5mm 0 1mm; }
        .cheio h1 { margin: 3mm 0 0; }
        .cheio .numero { margin-bottom: 3mm; }
        .numero { text-align: center; margin-bottom: 5mm; }
    </style>
</head>
<body class="{{ $disciplinas->count() > 8 ? 'cheio' : '' }}">
    @php($o = $aluno->sexo === 'F' ? 'a' : 'o')
    <div class="moldura"></div>
    @include('documentos-escolares.partials.rodape')
    @include('documentos-escolares.partials.cabecalho', ['comQr' => true])
    <h1>Certificado</h1>
    <div class="numero">N.º {{ \App\Models\DocumentoEmitido::numeroImpresso($registo ?? null, $emitidoEm->year) }}</div>
    <p>
        Certifica-se que @include('documentos-escolares.partials.identificacao')
        com o n.º de matrícula {{ $aluno->numero_matricula }}, concluiu nesta instituição a
        <strong>{{ $turma->classe->nome ?? '—' }}</strong>@if ($turma->classe?->nivelEnsino) do <strong>{{ $turma->classe->nivelEnsino->nome }}</strong>@endif{{ '' }}@if ($turma->curso), no curso de <strong>{{ $turma->curso->nome }}</strong>@endif,
        no ano lectivo de <strong>{{ $anoLectivo->designacao ?? '—' }}</strong>, com as seguintes classificações finais:
    </p>
    <table class="notas {{ $disciplinas->count() > 8 ? 'compacta' : '' }}">
        <thead>
            <tr>
                <th style="width: 8%">N.º</th>
                <th>Disciplina</th>
                <th style="width: 18%">Classificação</th>
                @unless ($criterios['qualitativo'])<th style="width: 26%">Por extenso</th>@endunless
            </tr>
        </thead>
        <tbody>
            @foreach ($disciplinas as $disciplina)
                <tr>
                    <td class="centro">{{ $loop->iteration }}</td>
                    <td>{{ $disciplina->nome }}</td>
                    <td class="centro final">{{ $finais[$disciplina->id]['texto'] ?? '—' }}</td>
                    @unless ($criterios['qualitativo'])<td>{{ $finais[$disciplina->id]['extenso'] ?? '—' }}</td>@endunless
                </tr>
            @endforeach
            @unless ($criterios['qualitativo'])
                <tr>
                    <td colspan="2" class="final">Média geral</td>
                    <td class="centro final">{{ $mediaGeral['texto'] ?? '' }}</td>
                    <td class="final">{{ $mediaGeral['extenso'] ?? '' }}</td>
                </tr>
            @endunless
        </tbody>
    </table>
    @include('documentos-escolares.partials.plano')
    <p>Para constar se passou o presente certificado, que vai assinado e autenticado com o carimbo em uso nesta instituição.</p>
    @include('documentos-escolares.partials.fecho')
</body>
</html>
