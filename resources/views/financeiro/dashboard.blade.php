<x-app-layout>
    @php
        $formatarAOA = fn ($valor) => number_format((float) $valor, 2, ',', '.') . ' Kz';
    @endphp

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <p class="directory-eyebrow"><i class="bi bi-graph-up-arrow"></i> Visão financeira</p>
            <h1 class="fs-4 mb-1">Dashboard financeiro</h1>
            <p class="text-muted mb-0">Estado actual da tesouraria · {{ now()->translatedFormat('F \d\e Y') }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('financeiro.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-cash-coin"></i> Cobranças
            </a>
            <a href="{{ route('financeiro.relatorios') }}" class="btn btn-outline-secondary">
                <i class="bi bi-bar-chart-line"></i> Relatórios
            </a>
        </div>
    </div>

    {{-- Cards topo --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #22c55e;">
                <div class="card-body">
                    <div class="small text-muted text-uppercase">Recebido este mês</div>
                    <div class="fs-4 fw-bold text-success">{{ $formatarAOA($recebidoMes) }}</div>
                    <div class="small text-muted">{{ now()->translatedFormat('F') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ef4444;">
                <div class="card-body">
                    <div class="small text-muted text-uppercase">Despesas este mês</div>
                    <div class="fs-4 fw-bold text-danger">{{ $formatarAOA($despesasMes) }}</div>
                    <div class="small text-muted">{{ now()->translatedFormat('F') }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid {{ $saldoMes >= 0 ? '#3b82f6' : '#f59e0b' }};">
                <div class="card-body">
                    <div class="small text-muted text-uppercase">Saldo do mês</div>
                    <div class="fs-4 fw-bold {{ $saldoMes >= 0 ? 'text-primary' : 'text-warning' }}">
                        {{ $saldoMes >= 0 ? '+' : '' }}{{ $formatarAOA($saldoMes) }}
                    </div>
                    <div class="small text-muted">recebido − despesas</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #8b5cf6;">
                <div class="card-body">
                    <div class="small text-muted text-uppercase">Em dívida (total)</div>
                    <div class="fs-4 fw-bold" style="color: #8b5cf6;">{{ $formatarAOA($saldoEmAbertoCentimos / 100) }}</div>
                    <div class="small text-muted">
                        {{ $quantidadeEmAberto }} cobrança(s)
                        @if($quantidadeAtrasadas > 0)
                            · <span class="text-danger">{{ $quantidadeAtrasadas }} vencida(s)</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Alerta de dívidas vencidas --}}
    @if($quantidadeAtrasadas > 0)
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-4">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>
                <strong>Existem {{ $quantidadeAtrasadas }} cobrança(s) vencida(s).</strong>
                <a href="{{ route('financeiro.index', ['estado_divida' => 'vencidas']) }}" class="alert-link ms-1">Ver detalhes →</a>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-4">
        {{-- Gráfico 6 meses --}}
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <strong>📈 Receita vs Despesa — últimos 6 meses</strong>
                </div>
                <div class="card-body">
                    <canvas id="graficoFinanceiro" height="120"></canvas>
                </div>
            </div>
        </div>

        {{-- Top turmas com dívidas --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <strong>⚠️ Turmas com mais dívida</strong>
                </div>
                <div class="card-body p-0">
                    @forelse($topTurmasDivida as $turma)
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <div>
                                <div class="fw-semibold">{{ $turma['turma']?->nome ?? 'Sem turma' }}</div>
                                <div class="small text-muted">
                                    {{ $turma['qtd_alunos'] }} aluno(s) · {{ $turma['qtd_dividas'] }} dívida(s)
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="fw-bold text-danger">{{ $formatarAOA($turma['total_saldo']) }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">
                            <i class="bi bi-check-circle fs-3 d-block mb-2"></i>
                            Sem dívidas em aberto.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Últimos pagamentos --}}
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <strong>🧾 Últimos recebimentos</strong>
            <a href="{{ route('financeiro.index') }}" class="btn btn-sm btn-outline-primary">Ver todos</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Data</th>
                        <th>Aluno</th>
                        <th>Turma</th>
                        <th class="text-end">Valor</th>
                        <th class="text-end">Recibo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ultimosPagamentos as $pagamento)
                        <tr>
                            <td>{{ $pagamento->data_pagamento->format('d/m/Y') }}</td>
                            <td>{{ $pagamento->mensalidade?->matricula?->aluno?->nome_completo ?? '—' }}</td>
                            <td>{{ $pagamento->mensalidade?->matricula?->turma?->nome ?? '—' }}</td>
                            <td class="text-end {{ $pagamento->isEstorno() ? 'text-danger' : 'text-success' }} fw-semibold">{{ $formatarAOA($pagamento->valor_pago) }}</td>
                            <td class="text-end">
                                @if ($pagamento->isEstorno())
                                    <span class="text-muted small">Devolução</span>
                                @else
                                <a href="{{ route('financeiro.pagamentos.recibo', $pagamento) }}"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-file-pdf"></i> PDF
                                </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Sem pagamentos registados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Chart.js --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('graficoFinanceiro');
        if (!ctx) return;

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($mesesGrafico),
                datasets: [
                    {
                        label: 'Receita',
                        data: @json($receitaGrafico),
                        backgroundColor: '#22c55e',
                        borderRadius: 6,
                    },
                    {
                        label: 'Despesa',
                        data: @json($despesaGrafico),
                        backgroundColor: '#ef4444',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: (c) => c.dataset.label + ': ' + new Intl.NumberFormat('pt-AO').format(c.raw) + ' Kz'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (v) => new Intl.NumberFormat('pt-AO').format(v) + ' Kz'
                        }
                    }
                }
            }
        });
    });
    </script>
</x-app-layout>