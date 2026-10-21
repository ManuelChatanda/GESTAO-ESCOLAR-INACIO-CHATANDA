<x-app-layout>
    @php
        $perfil = Auth::user()->perfil;
        $isDirecao = Auth::user()->isDirecao();
        $isSecretaria = $perfil === 'secretaria';
        $isProfessor = Auth::user()->isProfessor();
    @endphp

    {{-- Cabeçalho Estilizado --}}
    <div class="d-flex justify-content-between align-items-end flex-wrap mb-5">
        <div>
            <h2 class="fw-bolder mb-1" style="color: #1a202c; letter-spacing: -1px;">
                Olá, {{ Auth::user()->name }} <span class="text-warning">✨</span>
            </h2>
            <p class="text-muted mb-0 fw-medium">
                <i class="bi bi-calendar3 me-2 text-primary"></i>
                {{ now()->locale('pt')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
            </p>
        </div>
        <div class="mt-3 mt-md-0">
            <span class="badge rounded-pill bg-white text-dark shadow-sm border px-4 py-2 fs-6 fw-bold">
                <i class="bi bi-person-badge text-primary me-2"></i>
                {{ ucfirst(Auth::user()->perfil ?? 'Utilizador') }}
            </span>
        </div>
    </div>

    {{-- Grelha de Cartões --}}
    <div class="row g-4 mb-5">
        {{-- 1. ANO LECTIVO --}}
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('ano_lectivos.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #20c997 0%, #0ea5e9 100%);">
                        <div class="p-icon"><i class="bi bi-calendar3"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalAnosLectivos }}</div>
                            <div class="p-label">Anos Letivos</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-calendar3"></i></div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 2. ALUNOS --}}
        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('alunos.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                        <div class="p-icon"><i class="bi bi-people"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalAlunos }}</div>
                            <div class="p-label">Alunos</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-people"></i></div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 3. TURMAS --}}
        @if ($isDirecao || $isSecretaria || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('turmas.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #10b981 0%, #059669 100%);">
                        <div class="p-icon"><i class="bi bi-building"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalTurmas }}</div>
                            <div class="p-label">Turmas</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-building"></i></div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 4. DISCIPLINAS --}}
        @if ($isDirecao || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('disciplinas.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <div class="p-icon"><i class="bi bi-book"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalDisciplinas }}</div>
                            <div class="p-label">Disciplinas</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-book"></i></div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 5. ESTRUTURA ESCOLAR --}}
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('niveis.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                        <div class="p-icon"><i class="bi bi-layers"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalNiveisEnsino }}</div>
                            <div class="p-label">Níveis de Ensino</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-layers"></i></div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('classes.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #f97316 0%, #ea580c 100%);">
                        <div class="p-icon"><i class="bi bi-collection"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalClasses }}</div>
                            <div class="p-label">Classes</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-collection"></i></div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('cursos.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #a855f7 0%, #7e22ce 100%);">
                        <div class="p-icon"><i class="bi bi-mortarboard-fill"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalCursos }}</div>
                            <div class="p-label">Cursos</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-mortarboard-fill"></i></div>
                    </div>
                </a>
            </div>
            
            {{-- UTILIZADORES --}}
            <div class="col-6 col-lg-3">
                <a href="{{ route('users.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
                        <div class="p-icon"><i class="bi bi-person-badge-fill"></i></div>
                        <div class="p-content">
                            <div class="p-num">{{ $totalUtilizadores }}</div>
                            <div class="p-label">Utilizadores</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-person-badge-fill"></i></div>
                    </div>
                </a>
            </div>

            {{-- VALORES DAS TAXAS --}}
            <div class="col-6 col-lg-3">
                <a href="{{ route('valores.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #eab308 0%, #ca8a04 100%);">
                        <div class="p-icon"><i class="bi bi-cash-stack"></i></div>
                        <div class="p-content">
                            <div class="p-num">💰</div>
                            <div class="p-label">Taxas</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-cash-stack"></i></div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 6. FINANCEIRO (Fundo Branco e Valor Destacado a Vermelho) --}}
        @if ($isDirecao || $isSecretaria)
            <div class="col-12 col-lg-6">
                <a href="{{ route('financeiro.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);">
                        <div class="d-flex align-items-center w-100 position-relative z-1">
                            <div class="p-icon p-icon-lg me-3" style="background: #fee2e2; color: #ef4444;">
                                <i class="bi bi-cash-coin"></i>
                            </div>
                            <div class="p-content">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="p-num">{{ $totalMensalidades }}</div>
                                        <div class="p-label">Mensalidades Pendentes</div>
                                    </div>
                                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3 py-2 mt-1">
                                        {{ $totalMensalidadesAtrasadas }} Vencidas
                                    </span>
                                </div>
                                <div class="mt-2 fs-5 fw-bold text-danger border-top pt-2" style="border-color: #fee2e2 !important;">
                                    {{ number_format($totalMensalidadesValorPendenteCentimos / 100, 2, ',', '.') }} Kz
                                </div>
                            </div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-cash-coin"></i></div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 7. AVALIAÇÃO E RENOVAÇÃO --}}
        @if ($isDirecao || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('notas.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <div class="p-icon"><i class="bi bi-clipboard-check"></i></div>
                        <div class="p-content">
                            <div class="p-num">📝</div>
                            <div class="p-label">Mini-Pauta</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-clipboard-check"></i></div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('pautas.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                        <div class="p-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
                        <div class="p-content">
                            <div class="p-num">📄</div>
                            <div class="p-label">Pauta Final</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('pautas.resultado-anual') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);">
                        <div class="p-icon"><i class="bi bi-check2-square"></i></div>
                        <div class="p-content">
                            <div class="p-num">🎓</div>
                            <div class="p-label">Resultado Anual</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-check2-square"></i></div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('matriculas.renovacao-lote') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                        <div class="p-icon"><i class="bi bi-arrow-repeat"></i></div>
                        <div class="p-content">
                            <div class="p-num">🔄</div>
                            <div class="p-label">Renovação em Lote</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-arrow-repeat"></i></div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 8. CONTROLO --}}
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('auditoria.index') }}" class="text-decoration-none">
                    <div class="premium-card" style="--gradient: linear-gradient(135deg, #e11d48 0%, #9f1239 100%);">
                        <div class="p-icon"><i class="bi bi-shield-check"></i></div>
                        <div class="p-content">
                            <div class="p-num">🛡️</div>
                            <div class="p-label">Auditoria</div>
                        </div>
                        <div class="p-bg-icon"><i class="bi bi-shield-check"></i></div>
                    </div>
                </a>
            </div>
        @endif

    </div>

    <style>
        /* Fundo geral da página */
        body { background-color: #f8fafc; }

        .premium-card {
            position: relative;
            background: #ffffff;
            border-radius: 20px;
            padding: 1.5rem;
            height: 100%;
            display: flex;
            align-items: center;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
            border: 1px solid rgba(226, 232, 240, 0.8);
            z-index: 1;
        }

        .premium-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: var(--gradient);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: -1;
        }

        .premium-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            border-color: transparent;
        }

        .premium-card:hover::before {
            opacity: 1;
        }

        .p-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: #fff;
            background: var(--gradient);
            flex-shrink: 0;
            margin-right: 1.25rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.4s;
            position: relative;
            z-index: 2;
        }

        .p-icon-lg {
            width: 70px;
            height: 70px;
            font-size: 2rem;
        }

        .premium-card:hover .p-icon {
            background: rgba(255, 255, 255, 0.2) !important;
            backdrop-filter: blur(10px);
            color: #fff !important;
            transform: scale(1.05);
            box-shadow: none;
        }

        .p-content {
            position: relative;
            z-index: 2;
            flex-grow: 1;
        }

        .p-num {
            font-size: 1.8rem;
            font-weight: 800;
            line-height: 1;
            color: #1e293b;
            letter-spacing: -1px;
            transition: color 0.4s;
        }

        .p-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #64748b;
            margin-top: 4px;
            transition: color 0.4s;
        }

        .premium-card:hover .p-num,
        .premium-card:hover .p-label {
            color: #ffffff;
        }

        .p-bg-icon {
            position: absolute;
            right: -10px;
            bottom: -20px;
            font-size: 7rem;
            color: #1e293b;
            opacity: 0.03;
            z-index: 1;
            transition: all 0.4s;
            pointer-events: none;
        }

        .premium-card:hover .p-bg-icon {
            color: #ffffff;
            opacity: 0.15;
            transform: scale(1.1) rotate(-5deg);
        }

        /* O cartão financeiro no Hover fica com o valor branco para não perder a leitura */
        .premium-card:hover .text-danger {
            color: #ffffff !important;
        }
        .premium-card:hover .badge {
            background: #ffffff !important;
            color: #ef4444 !important;
        }
    </style>
</x-app-layout>