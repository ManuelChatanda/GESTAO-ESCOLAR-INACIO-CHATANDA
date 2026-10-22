<x-app-layout>
    @php
        $perfil = Auth::user()->perfil;
        $isDirecao = Auth::user()->isDirecao();
        $isSecretaria = $perfil === 'secretaria';
        $isProfessor = Auth::user()->isProfessor();

        // ✅ Verificação da licença
        $diasRestantes = \App\Models\Configuracao::diasRestantes();
        $config = \App\Models\Configuracao::first();
    @endphp

    {{-- ✅ ALERTA DE LICENÇA A EXPIRAR --}}
    @if($diasRestantes !== null && $diasRestantes <= 2)
        <div class="alert alert-{{ $diasRestantes <= 0 ? 'danger' : 'warning' }} alert-dismissible fade show border-2 border-{{ $diasRestantes <= 0 ? 'danger' : 'warning' }} shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <i class="bi bi-exclamation-triangle-fill fs-3 {{ $diasRestantes <= 0 ? 'text-danger' : 'text-warning' }}"></i>
                <div class="flex-grow-1">
                    @if($diasRestantes <= 0)
                        <h5 class="mb-1 fw-bold text-danger">
                            <i class="bi bi-x-octagon-fill me-1"></i> LICENÇA EXPIRADA!
                        </h5>
                        <p class="mb-0">
                            A licença do sistema <strong>já expirou</strong>. 
                            Contacte o administrador para renovar o acesso.
                        </p>
                    @else
                        <h5 class="mb-1 fw-bold text-warning-emphasis">
                            <i class="bi bi-clock-history me-1"></i> Licença a expirar em breve!
                        </h5>
                        <p class="mb-0">
                            A licença do sistema expira 
                            <strong>em {{ $diasRestantes }} dia{{ $diasRestantes > 1 ? 's' : '' }}</strong>
                            @if($config && $config->data_expiracao)
                                ({{ $config->data_expiracao->format('d/m/Y') }})
                            @endif.
                            Contacte o administrador para renovar.
                        </p>
                    @endif
                </div>
                @if(Auth::user()->perfil === 'admin' || Auth::user()->perfil === 'direcao')
                    <a href="{{ route('renovar.form') }}" class="btn btn-sm btn-dark fw-bold text-nowrap">
                        <i class="bi bi-shield-lock me-1"></i> Renovar
                    </a>
                @endif
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    {{-- Cabeçalho Estilizado --}}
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

    {{-- Grelha de Cartões (Um pouco maiores) --}}
    <div class="row g-3 mb-5">
        
        {{-- 1. ANO LECTIVO --}}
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

        {{-- 2. ALUNOS --}}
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

        {{-- 3. TURMAS --}}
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

        {{-- 4. DISCIPLINAS --}}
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

        {{-- 5. ESTRUTURA ESCOLAR --}}
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('niveis.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                        <div class="slim-icon"><i class="bi bi-layers"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalNiveisEnsino }}</div>
                            <div class="slim-label">Níveis de Ensino</div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('classes.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #f97316 0%, #ea580c 100%);">
                        <div class="slim-icon"><i class="bi bi-collection"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalClasses }}</div>
                            <div class="slim-label">Classes</div>
                        </div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('cursos.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #a855f7 0%, #7e22ce 100%);">
                        <div class="slim-icon"><i class="bi bi-mortarboard-fill"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalCursos }}</div>
                            <div class="slim-label">Cursos</div>
                        </div>
                    </div>
                </a>
            </div>
            
            {{-- UTILIZADORES --}}
            <div class="col-6 col-lg-3">
                <a href="{{ route('users.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);">
                        <div class="slim-icon"><i class="bi bi-person-badge-fill"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">{{ $totalUtilizadores }}</div>
                            <div class="slim-label">Utilizadores</div>
                        </div>
                    </div>
                </a>
            </div>

            {{-- VALORES DAS TAXAS --}}
            <div class="col-6 col-lg-3">
                <a href="{{ route('valores.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #eab308 0%, #ca8a04 100%);">
                        <div class="slim-icon"><i class="bi bi-cash-stack"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">💰</div>
                            <div class="slim-label">Taxas</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 6. FINANCEIRO (Destaque) --}}
        @if ($isDirecao || $isSecretaria)
            <div class="col-12 col-lg-6">
                <a href="{{ route('financeiro.index') }}" class="text-decoration-none">
                    <div class="slim-card slim-finance" style="--gradient: linear-gradient(135deg, #ef4444 0%, #b91c1c 100%);">
                        <div class="d-flex align-items-center w-100 position-relative z-1">
                            <div class="slim-icon icon-lg me-3" style="background: #fee2e2; color: #ef4444;">
                                <i class="bi bi-cash-coin"></i>
                            </div>
                            <div class="slim-content">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="slim-num">{{ $totalMensalidades }}</div>
                                        <div class="slim-label">Mensalidades Pendentes</div>
                                    </div>
                                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-2 py-1 mt-1">
                                        {{ $totalMensalidadesAtrasadas }} Vencidas
                                    </span>
                                </div>
                                <div class="mt-2 fs-6 fw-bold text-danger border-top pt-2" style="border-color: #fee2e2 !important;">
                                    {{ number_format($totalMensalidadesValorPendenteCentimos / 100, 2, ',', '.') }} Kz
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 7. AVALIAÇÃO E RENOVAÇÃO --}}
        @if ($isDirecao || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('notas.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                        <div class="slim-icon"><i class="bi bi-clipboard-check"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">📝</div>
                            <div class="slim-label">Mini-Pauta</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('pautas.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);">
                        <div class="slim-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">📄</div>
                            <div class="slim-label">Pauta Final</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('pautas.resultado-anual') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);">
                        <div class="slim-icon"><i class="bi bi-check2-square"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">🎓</div>
                            <div class="slim-label">Resultado Anual</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('matriculas.renovacao-lote') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);">
                        <div class="slim-icon"><i class="bi bi-arrow-repeat"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">🔄</div>
                            <div class="slim-label">Renovação em Lote</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 8. CONTROLO --}}
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('auditoria.index') }}" class="text-decoration-none">
                    <div class="slim-card" style="--gradient: linear-gradient(135deg, #e11d48 0%, #9f1239 100%);">
                        <div class="slim-icon"><i class="bi bi-shield-check"></i></div>
                        <div class="slim-content">
                            <div class="slim-num">🛡️</div>
                            <div class="slim-label">Auditoria</div>
                        </div>
                    </div>
                </a>
            </div>
        @endif

    </div>

    <style>
        /* Fundo geral da página */
        body { background-color: #f8fafc; }

        /* O Cartão Fino */
        .slim-card {
            position: relative;
            background: #ffffff;
            border-radius: 14px;
            padding: 1rem 1.25rem;
            height: 100%;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            overflow: hidden;
            z-index: 1;
        }

        .slim-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: var(--gradient);
            opacity: 0;
            transition: opacity 0.3s ease;
            z-index: -1;
        }

        .slim-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.08);
            border-color: transparent;
        }

        .slim-card:hover::before {
            opacity: 1;
        }

        .slim-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #fff;
            background: var(--gradient);
            flex-shrink: 0;
            margin-right: 0.85rem;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            position: relative;
            z-index: 2;
        }

        .slim-icon.icon-lg {
            width: 54px;
            height: 54px;
            font-size: 1.6rem;
        }

        .slim-card:hover .slim-icon {
            background: rgba(255, 255, 255, 0.2) !important;
            backdrop-filter: blur(10px);
            color: #fff !important;
            transform: scale(1.08);
            box-shadow: none;
        }

        .slim-content {
            position: relative;
            z-index: 2;
            flex-grow: 1;
        }

        .slim-num {
            font-size: 1.7rem;
            font-weight: 800;
            line-height: 1;
            color: #1e293b;
            letter-spacing: -0.5px;
            transition: color 0.3s;
        }

        .slim-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #64748b;
            margin-top: 3px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            transition: color 0.3s;
        }

        .slim-card:hover .slim-num,
        .slim-card:hover .slim-label {
            color: #ffffff;
        }

        .slim-finance .slim-num {
            font-size: 2rem;
            color: #ef4444;
        }
        .slim-finance:hover .slim-num {
            color: #ffffff;
        }
        .slim-finance:hover .text-danger {
            color: #ffffff !important;
        }
        .slim-finance:hover .badge {
            background: #ffffff !important;
            color: #ef4444 !important;
        }
        .slim-finance:hover .border-top {
            border-color: rgba(255, 255, 255, 0.2) !important;
        }
    </style>
</x-app-layout>