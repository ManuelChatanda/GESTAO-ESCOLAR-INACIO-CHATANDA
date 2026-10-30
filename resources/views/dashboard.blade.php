<x-app-layout>
    @php
        $perfil = Auth::user()->perfil;
        $isDirecao = Auth::user()->isDirecao();
        $isSecretaria = $perfil === 'secretaria';
        $isProfessor = Auth::user()->isProfessor();
    @endphp

    {{-- Cabeçalho — só a data --}}
    <div class="d-flex justify-content-between align-items-end flex-wrap mb-4">
        <div>
            <p class="text-muted mb-0 fw-bold" style="font-size: 0.95rem;">
                <i class="bi bi-calendar3 me-2 text-primary"></i>
                {{ now()->locale('pt')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
            </p>
        </div>
    </div>

    {{-- PRIMEIRA LINHA: 4 CARTÕES (sem ícones) --}}
    <div class="row g-3 mb-4">
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('ano_lectivos.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #20c997 0%, #0ea5e9 100%);">
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalAnosLectivos }}</div>
                            <div class="slim-label">Anos Letivos</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('alunos.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalAlunos }}</div>
                            <div class="slim-label">Alunos</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('turmas.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalTurmas }}</div>
                            <div class="slim-label">Turmas</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('disciplinas.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalDisciplinas }}</div>
                            <div class="slim-label">Disciplinas</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif
    </div>

    {{-- SEGUNDA LINHA: GRÁFICOS --}}
    @if ($isDirecao || $isSecretaria)
        <div class="row g-4 mb-5">

            {{-- GRÁFICO 1: ALUNOS POR CLASSE --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100 overflow-hidden" style="border-radius: 16px;">
                    <i class="bi bi-people-fill position-absolute text-primary" style="font-size: 15rem; right: -20px; bottom: -30px; opacity: 0.04; z-index: 0;"></i>

                    <div class="card-header bg-white border-0 pt-4 pb-0 position-relative z-1">
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-bar-chart-fill text-primary me-2"></i>Alunos por Classe
                        </h5>
                    </div>
                    <div class="card-body position-relative z-1">
                        <div style="height: 320px; position: relative;">
                            <canvas id="graficoAlunosClasse"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- GRÁFICO 2: TAXA DE COBRANÇA --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100 overflow-hidden" style="border-radius: 16px;">
                    <i class="bi bi-cash-coin position-absolute text-success" style="font-size: 15rem; right: -20px; bottom: -30px; opacity: 0.04; z-index: 0;"></i>

                    <div class="card-header bg-white border-0 pt-4 pb-0 position-relative z-1">
                        <h5 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-pie-chart-fill text-success me-2"></i>Taxa de Cobrança
                        </h5>
                    </div>
                    <div class="card-body position-relative z-1 d-flex flex-column justify-content-center">

                        {{-- ✅ Legenda minimalista --}}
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

                        <div style="height: 230px; position: relative;">
                            <canvas id="graficoFinanceiro"></canvas>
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

    {{-- ESTILOS --}}
    <style>
        body { background-color: #f8fafc; }

        .slim-card {
            position: relative;
            background: #ffffff;
            border-radius: 12px;
            padding: 1.75rem 1.25rem 1.5rem;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            overflow: hidden;
            z-index: 1;
        }

        .slim-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 4px;
            background: var(--gradient);
            transition: opacity 0.4s ease;
        }

        .slim-card::after {
            content: '';
            position: absolute;
            inset: 0;
            background: var(--gradient);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: -1;
        }

        .slim-content { position: relative; z-index: 2; }

        .slim-num {
            font-size: 2.25rem;
            font-weight: 800;
            line-height: 1;
            color: #0f172a;
            letter-spacing: -1px;
            transition: color 0.4s ease;
        }

        .slim-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: #64748b;
            margin-top: 8px;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            transition: color 0.4s ease;
        }

        .slim-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px -12px rgba(15, 23, 42, 0.18);
            border-color: transparent;
        }

        .slim-card:hover::before { opacity: 0; }
        .slim-card:hover::after  { opacity: 1; }

        .slim-card:hover .slim-num,
        .slim-card:hover .slim-label { color: #ffffff; }
    </style>

    {{-- SCRIPT DOS GRÁFICOS --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            Chart.defaults.font.family = "'Source Sans 3', sans-serif";
            Chart.defaults.color = '#64748b';

            // ============================================================
            // GRÁFICO 1 — Alunos por Classe (barras finas)
            // ============================================================
            const ctx1 = document.getElementById('graficoAlunosClasse');
            if (ctx1) {
                const barGradient = ctx1.getContext('2d').createLinearGradient(0, 0, 0, 320);
                barGradient.addColorStop(0,   'rgba(37, 99, 235, 0.95)');
                barGradient.addColorStop(0.55,'rgba(59, 130, 246, 0.75)');
                barGradient.addColorStop(1,   'rgba(96, 165, 250, 0.35)');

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
                                callbacks: { label: function(context) { return context.parsed.y + ' alunos'; } }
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

            // ============================================================
            // GRÁFICO 2 — Taxa de Cobrança (doughnut melhorado)
            // ============================================================
            const ctx2 = document.getElementById('graficoFinanceiro');
            if (ctx2) {
                const pago   = {{ ($valorTotalPagoCentimos ?? 0) / 100 }};
                const divida = {{ ($totalMensalidadesValorPendenteCentimos ?? 0) / 100 }};
                const semDados = (pago + divida) === 0;

                // 🎨 Gradiente radial nos arcos (mais claro fora, escuro dentro)
                const gradientPago = ctx2.getContext('2d').createRadialGradient(0, 0, 60, 0, 0, 120);
                gradientPago.addColorStop(0, '#059669');   // interior escuro
                gradientPago.addColorStop(1, '#34d399');   // exterior claro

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
                        cutout: '65%',              /* ← anel mais grosso (era 72%) */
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
                                    label: function(context) {
                                        const total = pago + divida;
                                        const valor = context.parsed;
                                        const pct   = total > 0 ? ((valor / total) * 100).toFixed(1) : 0;
                                        let label = context.label || '';
                                        if (label) { label += ': '; }
                                        label += new Intl.NumberFormat('pt-AO', {
                                            style: 'currency', currency: 'AOA'
                                        }).format(valor);
                                        label += ` (${pct}%)`;   /* ← mostra percentagem */
                                        return label;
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