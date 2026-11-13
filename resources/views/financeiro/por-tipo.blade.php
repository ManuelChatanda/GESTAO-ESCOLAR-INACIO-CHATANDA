<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">📊 Totais por Tipo de Cobrança</h2>
            <p class="text-muted mb-0">Quanto entrou por cada categoria: propinas, matrículas, documentos, etc.</p>
        </div>
        <div class="col-md-4 text-end">
            <div class="d-flex gap-2 justify-content-end">
                <a href="{{ route('financeiro.por-tipo.csv', ['ano_lectivo_id' => $anoSelecionado]) }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Exportar CSV
                </a>
                <a href="{{ route('financeiro.relatorios') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>

    {{-- Filtro por ano lectivo --}}
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Ano lectivo</label>
                    <select name="ano_lectivo_id" class="form-select" onchange="this.form.submit()">
                        @foreach($anos as $ano)
                            <option value="{{ $ano->id }}" @selected($anoSelecionado == $ano->id)>
                                {{ $ano->designacao }}
                                @if($ano->ativo) (activo) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <a href="{{ route('financeiro.por-tipo') }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise"></i> Actual
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- Cards de resumo geral --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">Total cobrado</div>
                    <div class="fs-3 fw-bold">{{ number_format($totalGeral['cobrado'], 2, ',', '.') }} Kz</div>
                    <div class="small text-muted">{{ $totalGeral['quantidade'] }} registo(s)</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #22c55e;">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">Total recebido</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($totalGeral['recebido'], 2, ',', '.') }} Kz</div>
                    <div class="small text-muted">
                        {{ $totalGeral['cobrado'] > 0 ? round(($totalGeral['recebido'] / $totalGeral['cobrado']) * 100) : 0 }}% do cobrado
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #ef4444;">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">Em dívida</div>
                    <div class="fs-3 fw-bold text-danger">{{ number_format($totalGeral['pendente'], 2, ',', '.') }} Kz</div>
                    <div class="small text-muted">
                        {{ $totalGeral['cobrado'] > 0 ? round(($totalGeral['pendente'] / $totalGeral['cobrado']) * 100) : 0 }}% do cobrado
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100" style="border-left: 4px solid #3b82f6;">
                <div class="card-body">
                    <div class="text-muted small text-uppercase">Taxa de cobrança</div>
                    <div class="fs-3 fw-bold text-primary">
                        {{ $totalGeral['cobrado'] > 0 ? round(($totalGeral['recebido'] / $totalGeral['cobrado']) * 100) : 0 }}%
                    </div>
                    <div class="small text-muted">recebido / cobrado</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Gráfico de barras --}}
    @if($totais->count() > 0)
        <div class="card mb-3">
            <div class="card-header bg-white"><strong>📈 Recebido por tipo</strong></div>
            <div class="card-body">
                <canvas id="graficoReceitas" height="{{ max(150, $totais->count() * 40) }}"></canvas>
            </div>
        </div>
    @endif

    {{-- Tabela detalhada --}}
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">💼 Detalhe por tipo de taxa</h5>
            <small class="text-muted">{{ $totais->count() }} tipo(s) com movimentos</small>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="min-width: 220px;">Tipo de cobrança</th>
                            <th class="text-center">Quantidade</th>
                            <th class="text-end">Cobrado</th>
                            <th class="text-end text-success">Recebido</th>
                            <th class="text-end text-danger">Em dívida</th>
                            <th class="text-center">Progresso</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($totais as $item)
                            @php
                                $percentagem = $item['cobrado'] > 0
                                    ? round(($item['recebido'] / $item['cobrado']) * 100)
                                    : 0;
                            @endphp
                            <tr>
                                <td><strong>{{ $item['label'] }}</strong></td>
                                <td class="text-center"><span class="badge text-bg-secondary">{{ $item['quantidade'] }}</span></td>
                                <td class="text-end">{{ number_format($item['cobrado'], 2, ',', '.') }} Kz</td>
                                <td class="text-end text-success fw-semibold">{{ number_format($item['recebido'], 2, ',', '.') }} Kz</td>
                                <td class="text-end text-danger">{{ number_format($item['pendente'], 2, ',', '.') }} Kz</td>
                                <td class="text-center" style="min-width: 150px;">
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar {{ $percentagem >= 80 ? 'bg-success' : ($percentagem >= 50 ? 'bg-warning' : 'bg-danger') }}"
                                             role="progressbar" style="width: {{ $percentagem }}%"></div>
                                    </div>
                                    <small class="text-muted">{{ $percentagem }}%</small>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                    Sem movimentos para o ano lectivo selecionado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($totais->count() > 0)
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td>TOTAL GERAL</td>
                                <td class="text-center">{{ $totalGeral['quantidade'] }}</td>
                                <td class="text-end">{{ number_format($totalGeral['cobrado'], 2, ',', '.') }} Kz</td>
                                <td class="text-end text-success">{{ number_format($totalGeral['recebido'], 2, ',', '.') }} Kz</td>
                                <td class="text-end text-danger">{{ number_format($totalGeral['pendente'], 2, ',', '.') }} Kz</td>
                                <td class="text-center">{{ $totalGeral['cobrado'] > 0 ? round(($totalGeral['recebido'] / $totalGeral['cobrado']) * 100) : 0 }}%</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="alert alert-info mt-3">
        <i class="bi bi-info-circle"></i>
        <strong>Como interpretar:</strong>
        <ul class="mb-0 mt-1">
            <li><strong>Cobrado</strong> — soma de todas as mensalidades criadas.</li>
            <li><strong>Recebido</strong> — soma dos pagamentos efectivamente registados.</li>
            <li><strong>Em dívida</strong> — diferença entre cobrado e recebido.</li>
        </ul>
    </div>

    @if($totais->count() > 0)
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('graficoReceitas');
        if (!ctx) return;
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($totais->pluck('label')),
                datasets: [{
                    label: 'Recebido (Kz)',
                    data: @json($totais->pluck('recebido')),
                    backgroundColor: '#22c55e',
                    borderRadius: 6,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true } }
            },
        });
    });
    </script>
    @endif
</x-app-layout>