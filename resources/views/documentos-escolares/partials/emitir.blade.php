{{-- Botão de uma declaração ou certificado. Quando a emissão já pode sair, abre o formulário do número. --}}
@php
    $pendente = $pendentes[$taxa] ?? null;
    $pago = in_array($taxa, $disponiveis);
    $emite = $pago || $gratuito($matricula, $taxa);
    $segunda = in_array($taxa, $pagos);
@endphp
@if ($pendente)
    <button class="btn btn-sm btn-warning w-100" disabled title="Pague {{ number_format($pendente->valor, 2, ',', '.') }} Kz no financeiro">⏳ {{ $rotulo }}</button>
@else
    <a href="{{ route($rota, $matricula) }}" target="_blank"
       class="btn btn-sm w-100 js-gera-pdf {{ $pago ? 'btn-success' : 'btn-outline-primary' }}"
       @if ($emite)
           data-emitir="{{ $tipo }}"
           data-titulo="{{ \App\Models\DocumentoEmitido::NOMES[$tipo] }}"
           data-aluno="{{ $matricula->aluno?->nome_completo }}"
           data-numero="{{ $tipo === 'certificado' ? ($certificados[$matricula->id] ?? '') : '' }}"
           data-ultimo="{{ $ultimos[$tipo] ?? '' }}"
           data-falta="{{ implode(', ', $matricula->aluno?->dadosEmFalta() ?? []) }}"
           data-ficha="{{ $matricula->aluno ? route('alunos.edit', $matricula->aluno) : '' }}"
       @endif
       title="{{ $pago ? 'Já pago — clique para emitir' : ($emite ? 'Clique para emitir' : ($segunda ? 'Segunda via — nova cobrança será gerada' : 'Será gerada uma cobrança no financeiro')) }}">
        {{ $pago ? '✅' : ($emite ? '📄' : '💰') }} {{ $segunda && ! $pago ? '2.ª via ' : '' }}{{ $rotulo }}
    </a>
@endif
