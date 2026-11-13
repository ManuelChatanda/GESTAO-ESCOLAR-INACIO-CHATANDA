@php
    $ordemDetalhe = (int) ($turmaSelecionada->classe->ordem ?? 0);
    $exameDetalhe = in_array($ordemDetalhe, [6, 9, 12], true);
@endphp
<details>
    <summary class="text-primary" style="cursor: pointer">Ver avaliações por disciplina</summary>
    <div class="table-responsive mt-2">
        <table class="table table-sm table-bordered mb-2">
            <thead>
                <tr>
                    <th>Disciplina</th>
                    <th>1.º Trimestre</th>
                    <th>2.º Trimestre</th>
                    <th>3.º Trimestre (MT3)</th>
                    @if ($exameDetalhe)
                        <th>Exame Nacional</th>
                        <th>MFED</th>
                    @else
                        <th>MFD</th>
                    @endif
                    <th>Resumo</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($aluno['detalhes'] as $detalhe)
                    <tr>
                        <td>{{ $detalhe['disciplina'] }}</td>
                        <td>{{ $detalhe['valores_trimestrais'][0] ?? 'Sem avaliação' }}</td>
                        <td>{{ $detalhe['valores_trimestrais'][1] ?? 'Sem avaliação' }}</td>
                        <td>{{ $detalhe['mt3'] ?? 'Sem avaliação' }}</td>
                        @if ($exameDetalhe)
                            <td class="{{ $detalhe['exame'] !== null && (float) $detalhe['exame'] < 10 ? 'text-danger fw-bold' : '' }}">
                                {{ $detalhe['exame'] ?? 'Sem exame' }}
                            </td>
                        @endif
                        <td class="{{ $detalhe['mfd'] !== null && (float) $detalhe['mfd'] < 10 ? 'text-danger fw-bold' : 'text-success fw-bold' }}">
                            {{ $detalhe['mfd'] ?? '—' }}
                        </td>
                        <td>{{ $detalhe['situacao'] ?? '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>