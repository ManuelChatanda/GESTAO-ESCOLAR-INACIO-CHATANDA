<!doctype html>
<html lang="pt">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Gestão Escolar</title>

    <script>
      (() => {
        'use strict';
        const root = document.documentElement;
        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try { stored = localStorage.getItem(STORAGE_KEY); } catch {}
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light'; 
        if (stored === 'dark' || stored === 'light') resolved = stored;
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
      })();
    </script>

    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" crossorigin="anonymous" media="print" onload="this.media = 'all'" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="{{ asset('template/assets/css/adminlte.css') }}" />

    <style>
        /* ====== SIDEBAR PREMIUM ====== */
        .sidebar-clean {
            background: #0f172a !important;
            border-right: 1px solid rgba(255, 255, 255, 0.1) !important;
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.2);
        }

        .sidebar-clean .brand-link {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: .8rem;
        }
        .sidebar-clean .brand-image {
            height: 32px;
            width: auto;
            margin: 0;
            float: none;
            object-fit: contain;
        }
        .sidebar-clean .brand-text {
            color: #ffffff !important;
            font-weight: 800;
            font-size: 1.1rem;
            letter-spacing: -0.5px;
        }

        .sidebar-clean .nav-header {
            color: #94a3b8 !important;
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 1.5rem 1.5rem .5rem !important;
        }

        .sidebar-clean .sidebar-link {
            display: flex;
            align-items: center;
            position: relative;
            margin: 4px 12px;
            padding: 10px 14px !important;
            border-radius: 12px;
            color: #ffffff !important;
            transition: all 0.3s ease;
            border: 1px solid transparent;
        }
        
        .sidebar-clean .sidebar-link p {
            margin: 0;
            font-size: .95rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            flex: 1;
            letter-spacing: 0.3px;
            color: #ffffff !important;
        }

        .sidebar-clean .sidebar-link .nav-icon {
            font-size: 1.2rem;
            width: 28px;
            margin-right: 12px;
            text-align: center;
            color: var(--cor, #94a3b8);
            transition: all 0.3s ease;
        }

        .sidebar-clean .sidebar-link:hover {
            background: rgba(255, 255, 255, 0.08) !important;
            border-color: rgba(255, 255, 255, 0.15);
            transform: translateX(4px);
        }
        .sidebar-clean .sidebar-link:hover .nav-icon {
            transform: scale(1.15);
            text-shadow: 0 0 10px var(--cor);
        }

        .sidebar-clean .sidebar-link.active {
            background: linear-gradient(90deg, rgba(56, 189, 248, 0.15) 0%, rgba(56, 189, 248, 0.03) 100%) !important;
            color: #ffffff !important;
            font-weight: 700;
            border-color: rgba(56, 189, 248, 0.2);
        }
        
        .sidebar-clean .sidebar-link.active::before {
            content: '';
            position: absolute;
            left: -12px;
            top: 50%;
            transform: translateY(-50%);
            height: 60%;
            width: 4px;
            border-radius: 0 4px 4px 0;
            background: #38bdf8;
            box-shadow: 0 0 12px #38bdf8;
        }

        .sidebar-clean .sidebar-link.active .nav-icon {
            color: var(--cor) !important;
            text-shadow: 0 0 8px var(--cor);
        }

        .sidebar-clean .sidebar-wrapper::-webkit-scrollbar { width: 4px; }
        .sidebar-clean .sidebar-wrapper::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 4px;
        }

        body {
            background-color: #f8fafc !important;
        }
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">

        {{-- HEADER --}}
        <nav class="app-header navbar navbar-expand bg-white shadow-sm border-bottom">
            <div class="container-fluid">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link text-dark" data-lte-toggle="sidebar" href="#" role="button" aria-label="Abrir/fechar menu">
                            <i class="bi bi-list fs-5"></i>
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto">
                    <li class="nav-item dropdown user-menu">
                        <a href="#" class="nav-link dropdown-toggle text-dark fw-semibold" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle me-1 fs-5 text-primary"></i>
                            <span class="d-none d-md-inline">{{ Auth::user()->name }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end shadow border-0 mt-2" style="border-radius: 12px;">
                            <li class="user-header bg-primary" style="border-radius: 12px 12px 0 0;">
                                <i class="bi bi-person-circle" style="font-size: 4rem;"></i>
                                <p>
                                    {{ Auth::user()->name }}
                                    <small>{{ ucfirst(Auth::user()->perfil ?? 'utilizador') }}</small>
                                </p>
                            </li>
                            <li class="user-footer p-3 d-flex justify-content-between">
                                <a href="{{ route('profile.edit') }}" class="btn btn-light border">
                                    <i class="bi bi-person me-1"></i> Perfil
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-danger">
                                        <i class="bi bi-box-arrow-right me-1"></i> Sair
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
        {{-- /HEADER --}}

        {{-- SIDEBAR --}}
        <aside class="app-sidebar sidebar-clean" data-bs-theme="dark">
            <div class="sidebar-brand">
                <a href="{{ route('dashboard') }}" class="brand-link">
                    {{-- ✅ LOGO DINÂMICO --}}
                    <img src="{{ logo_escola() }}" alt="Gestão Escolar" class="brand-image" />
                    {{-- ✅ NOME FIXO --}}
                    <span class="brand-text">Gestão Escolar</span>
                </a>
            </div>

            <div class="sidebar-wrapper">
                <nav class="mt-2" aria-label="Menu principal">
                    <ul class="nav sidebar-menu flex-column"
                        data-lte-toggle="treeview"
                        data-accordion="false"
                        id="navigation">

                        <li class="nav-header">Início</li>
                        <li class="nav-item">
                            <a href="{{ route('dashboard') }}"
                               class="nav-link sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                               style="--cor:#38bdf8">
                                <i class="nav-icon bi bi-speedometer2"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao']))
                            <li class="nav-header">1. Preparar ano letivo</li>
                            <li class="nav-item">
                                <a href="{{ route('ano_lectivos.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('ano_lectivos.*') ? 'active' : '' }}"
                                   style="--cor:#22d3ee">
                                    <i class="nav-icon bi bi-calendar-range-fill"></i>
                                    <p>Anos Lectivos</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('niveis.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('niveis.*') ? 'active' : '' }}"
                                   style="--cor:#fb923c">
                                    <i class="nav-icon bi bi-layers-fill"></i>
                                    <p>Níveis de Ensino</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('classes.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('classes.*') ? 'active' : '' }}"
                                   style="--cor:#facc15">
                                    <i class="nav-icon bi bi-mortarboard"></i>
                                    <p>Classes</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('cursos.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('cursos.*') ? 'active' : '' }}"
                                   style="--cor:#a78bfa">
                                    <i class="nav-icon bi bi-mortarboard-fill"></i>
                                    <p>Cursos</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('disciplinas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('disciplinas.*') ? 'active' : '' }}"
                                   style="--cor:#f472b6">
                                    <i class="nav-icon bi bi-book-fill"></i>
                                    <p>Disciplinas</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('salas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('salas.*') ? 'active' : '' }}"
                                   style="--cor:#fb923c">
                                    <i class="nav-icon bi bi-door-open"></i>
                                    <p>Salas</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{ route('valores.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('valores.*') ? 'active' : '' }}"
                                   style="--cor:#ffc107">
                                    <i class="nav-icon bi bi-cash-stack"></i>
                                    <p>Valores das Taxas</p>
                                </a>
                            </li>

                            @if(Auth::user()->perfil === 'admin')
                                <li class="nav-item">
                                    <a href="{{ route('users.index') }}"
                                       class="nav-link sidebar-link {{ request()->routeIs('users.*') ? 'active' : '' }}"
                                       style="--cor:#fbbf24">
                                        <i class="nav-icon bi bi-person-badge-fill"></i>
                                        <p>Utilizadores</p>
                                    </a>
                                </li>
                            @endif
                        @endif

                        <li class="nav-header">2. Organizar turmas</li>
                        <li class="nav-item">
                            <a href="{{ route('turmas.index') }}"
                               class="nav-link sidebar-link {{ request()->routeIs('turmas.*') ? 'active' : '' }}"
                               style="--cor:#4ade80">
                                <i class="nav-icon bi bi-building"></i>
                                <p>Turmas</p>
                            </a>
                        </li>

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                            <li class="nav-header">3. Cadastrar e matricular</li>
                            <li class="nav-item">
                                <a href="{{ route('alunos.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('alunos.*') ? 'active' : '' }}"
                                   style="--cor:#60a5fa">
                                    <i class="nav-icon bi bi-people"></i>
                                    <p>Alunos</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('matriculas.create') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('matriculas.create', 'matriculas.store') ? 'active' : '' }}"
                                   style="--cor:#34d399">
                                    <i class="nav-icon bi bi-person-plus"></i>
                                    <p>Matrículas</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{ route('matriculas.renovacao-lote') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('matriculas.renovacao-lote*') ? 'active' : '' }}"
                                   style="--cor:#f59e0b">
                                    <i class="nav-icon bi bi-arrow-repeat"></i>
                                    <p>Renovação em Lote</p>
                                </a>
                            </li>
                        @endif

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                            <li class="nav-header">4. Acompanhar a escola</li>
                            <li class="nav-item">
                                <a href="{{ route('financeiro.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('financeiro.*') ? 'active' : '' }}"
                                   style="--cor:#f87171">
                                    <i class="nav-icon bi bi-cash-coin"></i>
                                    <p>Financeiro</p>
                                </a>
                            </li>
                        @endif

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'professor', 'secretaria']))
                            <li class="nav-header">5. Avaliar e encerrar o ano</li>
                        @endif
                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'professor']))
                            <li class="nav-item">
                                <a href="{{ route('notas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('notas.*') ? 'active' : '' }}"
                                   style="--cor:#fbbf24">
                                    <i class="nav-icon bi bi-clipboard-check"></i>
                                    <p>Mini-Pauta</p>
                                </a>
                            </li>
                        @endif
                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                            <li class="nav-item">
                                <a href="{{ route('pautas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('pautas.index', 'pautas.pdf') ? 'active' : '' }}"
                                   style="--cor:#f87171">
                                    <i class="nav-icon bi bi-file-earmark-text"></i>
                                    <p>Pauta Final</p>
                                </a>
                            </li>
                        @endif
                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao']))
                            <li class="nav-item">
                                <a href="{{ route('pautas.resultado-anual') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('pautas.resultado-anual*') ? 'active' : '' }}"
                                   style="--cor:#38bdf8">
                                    <i class="nav-icon bi bi-check2-square"></i>
                                    <p>Resultado Anual</p>
                                </a>
                            </li>
                        @endif

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao']))
                            <li class="nav-header">6. Controlo</li>
                            <li class="nav-item">
                                <a href="{{ route('auditoria.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('auditoria.*') ? 'active' : '' }}"
                                   style="--cor:#a3e635">
                                    <i class="nav-icon bi bi-clock-history"></i>
                                    <p>Auditoria</p>
                                </a>
                            </li>
                        @endif

                        {{-- ✅ CONFIGURAÇÃO DO SISTEMA (só admin) --}}
                        @if(Auth::user()->perfil === 'admin')
                            <li class="nav-header">7. Sistema</li>
                            <li class="nav-item">
                                <a href="{{ route('configuracoes.edit') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('configuracoes.*') ? 'active' : '' }}"
                                   style="--cor:#e879f9">
                                    <i class="nav-icon bi bi-gear-fill"></i>
                                    <p>Configuração do Sistema</p>
                                </a>
                            </li>
                        @endif

                    </ul>
                </nav>
            </div>
        </aside>
        {{-- /SIDEBAR --}}

        {{-- APP MAIN --}}
        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-sm-6">
                            <h1 class="mb-0 fs-3 fw-bold text-dark">
                                @yield('page_title', 'Dashboard')
                            </h1>
                        </div>
                    </div>
                </div>
            </div>

            <div class="app-content">
                <div class="container-fluid">
                    {{ $slot }}
                </div>
            </div>
        </main>
        {{-- /APP MAIN --}}

        {{-- FOOTER --}}
        <footer class="app-footer bg-white border-top">
            <div class="float-end d-none d-sm-inline text-muted">Sistema de Gestão Escolar</div>
            <strong class="text-muted">
                Copyright &copy; {{ date('Y') }} - Gestão Escolar.
            </strong>
            <span class="text-muted">Todos os direitos reservados.</span>
        </footer>
        {{-- /FOOTER --}}

    </div>

    {{-- SCRIPTS --}}
    <script src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/browser/overlayscrollbars.browser.es6.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="{{ asset('template/assets/js/adminlte.js') }}"></script>

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector('.sidebar-wrapper');
        const isMobile = window.innerWidth <= 992;
        if (sidebarWrapper && window.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined && !isMobile) {
          window.OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: { theme: 'os-theme-light', autoHide: 'leave', clickScroll: true },
          });
        }
      });
    </script>
</body>
</html>