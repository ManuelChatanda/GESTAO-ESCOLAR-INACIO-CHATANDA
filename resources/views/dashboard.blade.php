<x-app-layout>
    @php
        $perfil = Auth::user()->perfil;
        $isDirecao = Auth::user()->isDirecao();
        $isSecretaria = $perfil === 'secretaria';
        $isProfessor = Auth::user()->isProfessor();
    @endphp

    {{-- Cabeçalho --}}
    <div class="d-flex justify-content-between align-items-end flex-wrap mb-4">
        <div>
            <h2 class="fw-bolder mb-1" style="color: #0f172a; letter-spacing: -1px; font-size: 1.8rem;">
                Olá, {{ Auth::user()->name }} <span class="text-warning">✨</span>
            </h2>
            <p class="text-muted mb-0 fw-medium" style="font-size: 0.95rem;">
                <i class="bi bi-calendar3 me-2 text-primary"></i>
                {{ now()->locale('pt')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
            </p>
        </div>
        <div class="mt-3 mt-md-0">
            <span class="badge rounded-pill bg-white text-dark shadow-sm border px-3 py-2 fs-6 fw-bold">
                <i class="bi bi-person-badge text-primary me-2"></i>
                {{ ucfirst(Auth::user()->perfil ?? 'Utilizador') }}
            </span>
        </div>
    </div>

    {{-- PRIMEIRA LINHA: 4 CARTÕES --}}
    <div class="row g-3 mb-4">
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('ano_lectivos.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #20c997 0%, #0ea5e9 100%);">
                        <div class="slim-icon"><i class="bi bi-calendar3"></i></div>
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
                        <div class="slim-icon"><i class="bi bi-people"></i></div>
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
                        <div class="slim-icon"><i class="bi bi-building"></i></div>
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
                        <div class="slim-icon"><i class="bi bi-book"></i></div>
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
            
            {{-- GRÁFICO 1: ALUNOS POR CLASSE (Barras) --}}
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm h-100 overflow-hidden" style="border-radius: 16px;">
                    <i class="bi bi-people-fill position-absolute text-primary" style="font-size: 15rem; right: -20px; bottom: -30px; opacity: 0.04; z-index: 0;"></i>
                    
                    <div class="card-header bg-white border-0 pt-4 pb-0 position-relative z-1">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Alunos por Classe</h5>
                    </div>
                    <div class="card-body position-relative z-1">
                        <div style="height: 300px; position: relative;">
                            <canvas id="graficoAlunosClasse"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            {{-- GRÁFICO 2: TAXA DE COBRANÇA (Doughnut) --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm h-100 overflow-hidden" style="border-radius: 16px;">
                    <i class="bi bi-cash-coin position-absolute text-success" style="font-size: 15rem; right: -20px; bottom: -30px; opacity: 0.04; z-index: 0;"></i>
                    
                    <div class="card-header bg-white border-0 pt-4 pb-0 position-relative z-1">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-pie-chart-fill text-success me-2"></i>Taxa de Cobrança</h5>
                    </div>
                    <div class="card-body position-relative z-1 d-flex flex-column justify-content-center">
                        <div style="height: 220px; position: relative;">
                            <canvas id="graficoFinanceiro"></canvas>
                            {{-- Texto no centro do Doughnut --}}
                            <div class="position-absolute top-50 start-50 translate-middle text-center">
                                <h2 class="fw-bold mb-0 text-dark">{{ $percentagemPaga }}%</h2>
                                <span class="text-muted small fw-bold text-uppercase">Pago</span>
                            </div>
                        </div>
                        <div class="row text-center mt-3">
                            <div class="col-6 border-end">
                                <span class="d-block text-muted small fw-bold text-uppercase mb-1">Total Entrado</span>
                                <h6 class="fw-bold text-success mb-0">{{ number_format($valorTotalPagoCentimos / 100, 2, ',', '.') }} Kz</h6>
                            </div>
                            <div class="col-6">
                                <span class="d-block text-muted small fw-bold text-uppercase mb-1">Dívida Pendente</span>
                                <h6 class="fw-bold text-danger mb-0">{{ number_format($totalMensalidadesValorPendenteCentimos / 100, 2, ',', '.') }} Kz</h6>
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
            position: relative; background: #ffffff; border-radius: 14px; padding: 1rem 1.25rem;
            height: 100%; display: flex; align-items: center; transition: all 0.3s ease;
            border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02); overflow: hidden; z-index: 1;
        }
        .slim-card::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: var(--gradient); opacity: 0; transition: opacity 0.3s ease; z-index: -1;
        }
        .slim-card:hover { transform: translateY(-4px); box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.08); border-color: transparent; }
        .slim-card:hover::before { opacity: 1; }
        .slim-icon {
            width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; color: #fff; background: var(--gradient); flex-shrink: 0; margin-right: 0.85rem;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1); transition: all 0.3s; position: relative; z-index: 2;
        }
        .slim-card:hover .slim-icon { background: rgba(255, 255, 255, 0.2) !important; backdrop-filter: blur(10px); color: #fff !important; transform: scale(1.08); box-shadow: none; }
        .slim-content { position: relative; z-index: 2; flex-grow: 1; }
        .slim-num { font-size: 1.7rem; font-weight: 800; line-height: 1; color: #1e293b; letter-spacing: -0.5px; transition: color 0.3s; }
        .slim-label { font-size: 0.8rem; font-weight: 700; color: #64748b; margin-top: 3px; text-transform: uppercase; letter-spacing: 0.4px; transition: color 0.3s; }
        .slim-card:hover .slim-num, .slim-card:hover .slim-label { color: #ffffff; }
    </style>

    {{-- SCRIPT DOS GRÁFICOS --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            
            Chart.defaults.font.family = "'Source Sans 3', sans-serif";
            Chart.defaults.color = '#64748b';

            // Gráfico 1: Alunos por Classe
            const ctx1 = document.getElementById('graficoAlunosClasse');
            if (ctx1) {
                new Chart(ctx1, {
                    type: 'bar',
                    data: {
                        labels: {!! json_encode($graficoLabels ?? []) !!},
                        datasets: [{
                            label: 'Alunos',
                            data: {!! json_encode($graficoData ?? []) !!},
                            backgroundColor: 'rgba(59, 130, 246, 0.85)',
                            borderColor: 'rgba(59, 130, 246, 1)',
                            borderWidth: 1,
                            borderRadius: 6,
                            barPercentage: 0.6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                displayColors: false,
                                callbacks: {
                                    label: function(context) { return context.parsed.y + ' Alunos'; }
                                }
                            }
                        },
                        scales: {
                            y: { 
                                beginAtZero: true, 
                                ticks: { stepSize: 1, precision: 0 },
                                grid: { borderDash: [5, 5], color: '#e2e8f0' },
                                border: { display: false }
                            },
                            x: { 
                                grid: { display: false },
                                border: { display: false },
                                ticks: { font: { weight: 'bold', size: 12 } }
                            }
                        }
                    }
                });
            }

            // Gráfico 2: Financeiro (Doughnut)
            const ctx2 = document.getElementById('graficoFinanceiro');
            if (ctx2) {
                const pago = {{ ($valorTotalPagoCentimos ?? 0) / 100 }};
                const divida = {{ ($totalMensalidadesValorPendenteCentimos ?? 0) / 100 }};

                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: ['Pago', 'Dívida'],
                        datasets: [{
                            data: [pago, divida],
                            backgroundColor: ['#10b981', '#ef4444'],
                            borderWidth: 0,
                            hoverOffset: 6,
                            spacing: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '75%',
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                callbacks: {
                                    label: function(context) {
                                        let label = context.label || '';
                                        if (label) { label += ': '; }
                                        label += new Intl.NumberFormat('pt-AO', { style: 'currency', currency: 'AOA' }).format(context.parsed);
                                        return label;
                                    }
                                }
                            }
                        }
                    }
                });
            }
        });
    </script>
</x-app-layout>