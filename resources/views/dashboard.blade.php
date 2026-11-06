<x-app-layout>
    @php
        $perfil = Auth::user()->perfil;
        $isDirecao = Auth::user()->isDirecao();
        $isSecretaria = $perfil === 'secretaria';
        $isProfessor = Auth::user()->isProfessor();
    @endphp

    <p class="text-muted mb-4">
        <i class="bi bi-calendar3 me-1 text-primary"></i>
        {{ now()->locale('pt')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
    </p>

    <div class="row g-3 mb-4">
        @if ($isDirecao)
            <div class="col-6 col-xl-3">
                <a href="{{ route('ano_lectivos.index') }}" class="dashboard-stat">
                    <span>
                        <span class="dashboard-stat-value">{{ $totalAnosLectivos }}</span>
                        <span class="dashboard-stat-label">Anos letivos</span>
                    </span>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-xl-3">
                <a href="{{ route('alunos.index') }}" class="dashboard-stat">
                    <span>
                        <span class="dashboard-stat-value">{{ $totalAlunos }}</span>
                        <span class="dashboard-stat-label">Alunos</span>
                    </span>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria || $isProfessor)
            <div class="col-6 col-xl-3">
                <a href="{{ route('turmas.index') }}" class="dashboard-stat">
                    <span>
                        <span class="dashboard-stat-value">{{ $totalTurmas }}</span>
                        <span class="dashboard-stat-label">Turmas</span>
                    </span>
                </a>
            </div>
        @endif

        @if ($isDirecao)
            <div class="col-6 col-xl-3">
                <a href="{{ route('disciplinas.index') }}" class="dashboard-stat">
                    <span>
                        <span class="dashboard-stat-value">{{ $totalDisciplinas }}</span>
                        <span class="dashboard-stat-label">Disciplinas</span>
                    </span>
                </a>
            </div>
        @endif
    </div>

    @if ($isDirecao || $isSecretaria)
        <div class="row g-4 mb-5">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100 overflow-hidden" style="border-radius: 16px;">
                    <i class="bi bi-people-fill position-absolute text-primary" style="font-size: 15rem; right: -20px; bottom: -30px; opacity: 0.04; z-index: 0;"></i>
                    <div class="card-header bg-white border-0 pt-4 pb-0 position-relative z-1">
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-bar-chart-fill text-primary me-2"></i>Alunos por Classe
                        </h5>
                    </div>
                    <div class="card-body position-relative z-1">
                        <div class="dashboard-chart dashboard-chart-tall">
                            <canvas id="graficoAlunosClasse" role="img" aria-label="Gráfico de alunos por classe"></canvas>
                        </div>
                        <p class="chart-fallback small text-muted mb-0" role="status" hidden>
                            O gráfico não ficou disponível. Os totais por classe continuam acessíveis nesta página.
                        </p>
                        <ul class="visually-hidden">
                            @foreach (($graficoLabels ?? []) as $indice => $rotulo)
                                <li>{{ $rotulo }}: {{ $graficoData[$indice] ?? 0 }} aluno(s)</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100 overflow-hidden" style="border-radius: 16px;">
                    <i class="bi bi-cash-coin position-absolute text-success" style="font-size: 15rem; right: -20px; bottom: -30px; opacity: 0.04; z-index: 0;"></i>
                    <div class="card-header bg-white border-0 pt-4 pb-0 position-relative z-1">
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-pie-chart-fill text-success me-2"></i>Taxa de Cobrança
                        </h5>
                    </div>
                    <div class="card-body position-relative z-1 d-flex flex-column justify-content-center">
                        @if (($valorTotalPagoCentimos ?? 0) + ($totalMensalidadesValorPendenteCentimos ?? 0) > 0)
                            <div class="d-flex justify-content-center gap-3 mb-2" style="font-size: 0.7rem; font-weight: 700;">
                                <span class="text-muted text-uppercase" style="letter-spacing: .8px;">
                                    <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#10b981;margin-right:6px;"></span>
                                    Pago
                                </span>
                                <span class="text-muted text-uppercase" style="letter-spacing: .8px;">
                                    <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#ef4444;margin-right:6px;"></span>
                                    Dívida
                                </span>
                            </div>
                        @endif
                        <div class="dashboard-chart dashboard-chart-compact">
                            <canvas id="graficoFinanceiro" role="img" aria-label="Gráfico de valores pagos e em dívida"></canvas>
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                @if (($valorTotalPagoCentimos ?? 0) + ($totalMensalidadesValorPendenteCentimos ?? 0) > 0)
                                    <h2 class="fw-bolder mb-0 text-dark">{{ $percentagemPaga }}%</h2>
                                    <span class="text-muted small fw-bold text-uppercase">Pago</span>
                                @else
                                    <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                                    <div class="text-muted small fw-bold text-uppercase mt-1">Sem dados</div>
                                @endif
                            </div>
                        </div>
                        <p class="chart-fallback small text-muted mb-0" role="status" hidden>
                            O gráfico não ficou disponível; os valores totais estão apresentados abaixo.
                        </p>
                        <div class="row text-center mt-3">
                            <div class="col-6 border-end">
                                <span class="d-block text-muted small fw-bold text-uppercase mb-1">Total Entrado</span>
                                <h6 class="fw-bolder text-success mb-0">{{ number_format($valorTotalPagoCentimos / 100, 2, ',', '.') }} Kz</h6>
                            </div>
                            <div class="col-6">
                                <span class="d-block text-muted small fw-bold text-uppercase mb-1">Dívida Pendente</span>
                                <h6 class="fw-bolder text-danger mb-0">{{ number_format($totalMensalidadesValorPendenteCentimos / 100, 2, ',', '.') }} Kz</h6>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') {
                document.querySelectorAll('.chart-fallback').forEach((message) => {
                    message.hidden = false;
                });
                return;
            }

            Chart.defaults.font.family = "'Source Sans 3', sans-serif";
            Chart.defaults.color = '#64748b';

            const ctx1 = document.getElementById('graficoAlunosClasse');
            if (ctx1) {
                const barGradient = ctx1.getContext('2d').createLinearGradient(0, 0, 0, 320);
                barGradient.addColorStop(0, 'rgba(37, 99, 235, 0.95)');
                barGradient.addColorStop(0.55, 'rgba(59, 130, 246, 0.75)');
                barGradient.addColorStop(1, 'rgba(96, 165, 250, 0.35)');

                new Chart(ctx1, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($graficoLabels ?? []) !!},
                        datasets: [{
                            label: 'Alunos',
                            data: {!! json_encode($graficoData ?? []) !!},
                            backgroundColor: barGradient,
                            hoverBackgroundColor: 'rgba(37, 99, 235, 1)',
                            borderWidth: 0,
                            borderRadius: 4,
                            borderSkipped: false,
                            barPercentage: 0.25,
                            categoryPercentage: 0.5
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: { duration: 700, easing: 'easeOutQuart' },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                titleFont: { weight: '700' },
                                padding: 12,
                                cornerRadius: 8,
                                displayColors: false,
                                callbacks: { label: (context) => `${context.parsed.y} alunos` }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { stepSize: 1, precision: 0, padding: 8, font: { size: 11, weight: '600' } },
                                grid: { color: 'rgba(148, 163, 184, 0.15)', drawTicks: false, lineWidth: 1 },
                                border: { display: false }
                            },
                            x: {
                                grid: { display: false },
                                border: { display: false },
                                ticks: { font: { weight: '700', size: 12 }, color: '#475569' }
                            }
                        }
                    }
                });
            }

            const ctx2 = document.getElementById('graficoFinanceiro');
            if (ctx2) {
                const pago = {{ ($valorTotalPagoCentimos ?? 0) / 100 }};
                const divida = {{ ($totalMensalidadesValorPendenteCentimos ?? 0) / 100 }};
                const semDados = (pago + divida) === 0;
                const gradientPago = ctx2.getContext('2d').createRadialGradient(0, 0, 60, 0, 0, 120);
                gradientPago.addColorStop(0, '#059669');
                gradientPago.addColorStop(1, '#34d399');
                const gradientDivida = ctx2.getContext('2d').createRadialGradient(0, 0, 60, 0, 0, 120);
                gradientDivida.addColorStop(0, '#dc2626');
                gradientDivida.addColorStop(1, '#f87171');

                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['Pago', 'Dívida'],
                        datasets: [{
                            data: semDados ? [1] : [pago, divida],
                            backgroundColor: semDados ? ['#e5e7eb'] : [gradientPago, gradientDivida],
                            hoverBackgroundColor: semDados ? ['#e5e7eb'] : ['#10b981', '#ef4444'],
                            borderColor: '#ffffff',
                            borderWidth: 3,
                            hoverOffset: semDados ? 0 : 8,
                            spacing: 0
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',
                        rotation: -90,
                        animation: { duration: 900, easing: 'easeOutQuart' },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                enabled: !semDados,
                                backgroundColor: '#0f172a',
                                titleFont: { weight: '700' },
                                padding: 12,
                                cornerRadius: 8,
                                callbacks: {
                                    label: function (context) {
                                        const total = pago + divida;
                                        const valor = context.parsed;
                                        const pct = total > 0 ? ((valor / total) * 100).toFixed(1) : 0;
                                        const label = context.label ? `${context.label}: ` : '';
                                        return `${label}${new Intl.NumberFormat('pt-AO', {
                                            style: 'currency', currency: 'AOA'
                                        }).format(valor)} (${pct}%)`;
                                    }
                                }
                            }
                        }
                    },
                    plugins: [{
                        id: 'sombraArcos',
                        beforeDatasetDraw(chart) {
                            chart.ctx.save();
                            chart.ctx.shadowColor = 'rgba(15, 23, 42, 0.15)';
                            chart.ctx.shadowBlur = 10;
                            chart.ctx.shadowOffsetY = 4;
                        },
                        afterDatasetDraw(chart) {
                            chart.ctx.restore();
                        }
                    }]
                });
            }
        });
    </script>
</x-app-layout>
