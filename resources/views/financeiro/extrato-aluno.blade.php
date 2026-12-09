<x-app-layout>
    @php
        $formatarAOA = fn (int $centimos) => number_format($centimos / 100, 2, ',', '.') . ' Kz';
        $rotulosMetodos = [
            'dinheiro' => 'Dinheiro',
            'transferencia' => 'Transferência',
            'multicaixa' => 'Multicaixa / TPA',
            'deposito' => 'Depósito',
        ];
        $coresEstados = [
            'pago' => 'success',
            'parcial' => 'info',
            'pendente' => 'secondary',
            'atrasado' => 'danger',
            'isento' => 'light',
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <p class="text-body-secondary small mb-1">Financeiro · Aluno</p>
            Turma: {{ $matriculaSelecionada?->turma?->nome ?? '—' }} ·
            Classe: {{ $matriculaSelecionada?->turma?->classe?->nome ?? '—' }} ·
            <p class="text-body-secondary mb-0">
                {{ $aluno->nome_completo }} · Matrícula {{ $aluno->numero_matricula }}
            </p>
        </div>
        <a href="{{ route('alunos.show', $aluno) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar à ficha
        </a>
    </div>

    <form method="GET" action="{{ route('financeiro.alunos.extrato', $aluno) }}" class="row g-2 align-items-end mb-4">
        <div class="col-sm-8 col-md-5 col-lg-4">
            <label for="ano_lectivo_id" class="form-label">Ano letivo</label>
            <select id="ano_lectivo_id" name="ano_lectivo_id" class="form-select" required @disabled($anosLectivos->isEmpty())>
                @forelse ($anosLectivos as $ano)
                    <option value="{{ $ano->id }}" @selected($anoSelecionado?->id === $ano->id)>
                        {{ $ano->designacao }}{{ $ano->ativo ? ' · Atual' : '' }}
                    </option>
                @empty
                    <option value="">Sem matrícula por ano letivo</option>
                @endforelse
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary" @disabled($anosLectivos->isEmpty())>
                <i class="bi bi-search me-1" aria-hidden="true"></i> Consultar
            </button>
        </div>
    </form>

    @if (! $anoSelecionado)
        <div class="alert alert-info">
            Este aluno ainda não tem matrícula associada a um ano letivo; não há extrato para consultar.
        </div>
    @else
        <div class="small text-body-secondary mb-3">
            Turma: {{ $anoSelecionado->pivot->turma_id ?? 'Matrícula do ano letivo' }} ·
            Ano letivo: {{ $anoSelecionado->designacao }}
        </div>

        <div class="row g-3 mb-4">
            @foreach ([
                ['label' => 'Total cobrado', 'value' => $formatarAOA($totalCobradoCentimos), 'icon' => 'bi-receipt', 'color' => '#0d6efd'],
                ['label' => 'Total pago', 'value' => $formatarAOA($totalPagoCentimos), 'icon' => 'bi-cash-stack', 'color' => '#198754'],
                ['label' => 'Saldo em aberto', 'value' => $formatarAOA($saldoEmAbertoCentimos), 'icon' => 'bi-exclamation-circle', 'color' => '#fd7e14'],
                ['label' => 'Cobranças atrasadas', 'value' => (string) $quantidadeAtrasadas, 'icon' => 'bi-calendar-x', 'color' => '#dc3545'],
            ] as $cartao)
                <div class="col-6 col-xl-3">
                    <div class="card h-100 border-0 shadow-sm border-start border-4" style="border-color:{{ $cartao['color'] }}!important">
                        <div class="card-body">
                            <div class="small text-muted">{{ $cartao['label'] }}</div>
                            <div class="fs-5 fw-semibold">{{ $cartao['value'] }}</div>
                            <i class="bi {{ $cartao['icon'] }} position-absolute top-0 end-0 m-3 fs-4 opacity-50"
                               style="color:{{ $cartao['color'] }}" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h3 class="fs-6 mb-0">Cobranças e pagamentos</h3>
                <div class="d-flex align-items-center gap-2">
                    <span class="small text-body-secondary">{{ $mensalidades->count() }} cobrança(s)</span>
                    <a href="{{ route('financeiro.alunos.recibo-geral', [$aluno, 'ano_lectivo_id' => $anoSelecionado->id]) }}"
                       class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Recibo geral
                    </a>
                </div>
            </div>
            @if ($mensalidades->isEmpty())
                <div class="card-body text-center text-body-secondary py-5">
                    Não há cobranças registadas para este ano letivo.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Referência</th>
                                <th>Vencimento</th>
                                <th class="text-end">Cobrado</th>
                                <th class="text-end">Pago</th>
                                <th class="text-end">Saldo</th>
                                <th>Situação</th>
                                <th>Pagamentos e recibos</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($mensalidades as $mensalidade)
                                <tr>
                                    {{-- ✅ CORREÇÃO AQUI: Mostra a descrição (Taxa de Renovação) se existir --}}
                                    <td>
                                        {{ $mensalidade->descricao ?? (($meses[$mensalidade->mes] ?? $mensalidade->mes) . ' ' . $mensalidade->ano) }}
                                    </td>
                                    <td>{{ $mensalidade->data_vencimento->format('d/m/Y') }}</td>
                                    <td class="text-end">{{ $formatarAOA($financeiro->centimos($mensalidade->valor)) }}</td>
                                    <td class="text-end">{{ $formatarAOA($mensalidade->pago_centimos) }}</td>
                                    <td class="text-end fw-semibold">{{ $formatarAOA($mensalidade->saldo_centimos) }}</td>
                                    <td>
                                        <span class="badge text-bg-{{ $coresEstados[$mensalidade->estado_extrato] ?? 'secondary' }}">
                                            {{ ucfirst($mensalidade->estado_extrato) }}
                                        </span>
                                    </td>
                                    <td>
                                        @forelse ($mensalidade->pagamentos as $pagamento)
                                            <div class="d-flex flex-wrap align-items-center gap-2 small {{ ! $loop->last ? 'mb-1' : '' }}">
                                                <span>{{ $pagamento->data_pagamento->format('d/m/Y') }}</span>
                                                <span>{{ $rotulosMetodos[$pagamento->metodo] ?? ucfirst($pagamento->metodo) }}</span>
                                                <strong class="{{ $pagamento->isEstorno() ? 'text-danger' : '' }}">
                                                    {{ $formatarAOA($financeiro->centimos($pagamento->valor_pago)) }}
                                                </strong>
                                                @if ($pagamento->isEstorno())
                                                    <span class="badge text-bg-danger">Devolução do pagamento #{{ $pagamento->estorno_de_id }}</span>
                                                    <span class="text-muted">{{ $pagamento->motivo_estorno }}</span>
                                                @else
                                                    <a href="{{ route('financeiro.pagamentos.recibo', $pagamento) }}" class="link-primary">Recibo</a>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-body-secondary small">Sem pagamento</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</x-app-layout>