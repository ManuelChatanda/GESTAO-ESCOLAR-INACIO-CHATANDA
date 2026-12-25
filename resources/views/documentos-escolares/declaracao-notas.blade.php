<!doctype html>
<html lang="pt-AO">
<head>
    <meta charset="utf-8">
    <title>Declaração com notas</title>
    @include('documentos-escolares.partials.estilo')
</head>
<body class="{{ $disciplinas->count() > 8 ? 'cheio' : '' }}">
    @php
        $o = $aluno->sexo === 'F' ? 'a' : 'o';
        $negativa = fn ($valor) => ! $criterios['qualitativo'] && $valor !== null && (float) $valor < $criterios['aprovacao'];
    @endphp
    @include('documentos-escolares.partials.rodape')
    @include('documentos-escolares.partials.cabecalho')
    <h1>Declaração n.º {{ \App\Models\DocumentoEmitido::numeroImpresso($registo ?? null, $emitidoEm->year) }}</h1>
    <p>
        Para os devidos efeitos, declara-se que @include('documentos-escolares.partials.identificacao')
        {{ $matricula->estado === 'ativa' ? "está matriculad{$o}" : "esteve matriculad{$o}" }} nesta instituição com o n.º
        <strong>{{ $aluno->numero_matricula }}</strong>, na <strong>{{ $turma->classe->nome ?? '—' }}</strong>,
        turma <strong>{{ $turma->nome }}</strong>@if ($turma->curso), curso de <strong>{{ $turma->curso->nome }}</strong>@endif,
        no ano lectivo de <strong>{{ $anoLectivo->designacao ?? '—' }}</strong>, com as seguintes classificações:
    </p>
    <table class="notas {{ $disciplinas->count() > 10 ? 'compacta' : '' }}">
        <thead>
            <tr>
                <th style="width: 7%">N.º</th>
                <th>Disciplina</th>
                <th style="width: 11%">I Trim.</th>
                <th style="width: 11%">II Trim.</th>
                <th style="width: 11%">III Trim.</th>
                <th style="width: 11%">{{ $criterios['qualitativo'] ? 'Classif. final' : 'Média final' }}</th>
                @unless ($criterios['qualitativo'])<th style="width: 21%">Por extenso</th>@endunless
            </tr>
        </thead>
        <tbody>
            @forelse ($disciplinas as $disciplina)
                @php($final = $finais[$disciplina->id] ?? null)
                <tr>
                    <td class="centro">{{ $loop->iteration }}</td>
                    <td>{{ $disciplina->nome }}</td>
                    @foreach ($periodos as $periodo => $rotulo)
                        @php($nota = $notas->get($periodo)?->get($disciplina->id))
                        <td class="centro {{ $negativa($nota?->media_final) ? 'negativa' : '' }}">
                            @if ($criterios['qualitativo'])
                                {{ \App\Services\CalculadoraNotas::nomeClassificacao($nota?->classificacao_qualitativa) ?? '—' }}
                            @else
                                {{ $nota?->media_final !== null ? number_format((float) $nota->media_final, 0, ',', '.') : '—' }}
                            @endif
                        </td>
                    @endforeach
                    <td class="centro final {{ $negativa($final['valor'] ?? null) ? 'negativa' : '' }}">{{ $final['texto'] ?? '—' }}</td>
                    @unless ($criterios['qualitativo'])<td>{{ $final['extenso'] ?? '—' }}</td>@endunless
                </tr>
            @empty
                <tr><td colspan="7" class="centro">Não há disciplinas curriculares configuradas para esta matrícula.</td></tr>
            @endforelse
            @if ($mediaGeral)
                <tr>
                    <td colspan="5" class="final">Média geral</td>
                    <td class="centro final {{ $negativa($mediaGeral['valor']) ? 'negativa' : '' }}">{{ $mediaGeral['texto'] }}</td>
                    <td class="final">{{ $mediaGeral['extenso'] }}</td>
                </tr>
            @endif
        </tbody>
    </table>
    @if ($resultadoFinal)
        <p>Resultado final do ano lectivo: <strong>{{ $resultadoFinal }}</strong>.</p>
    @endif
    @include('documentos-escolares.partials.plano')
    <p>
        Por ser verdade e me ter sido solicitada, mandei passar a presente declaração, que vai por mim assinada
        e autenticada com o carimbo em uso nesta instituição.
    </p>
    @include('documentos-escolares.partials.fecho')
</body>
</html>
