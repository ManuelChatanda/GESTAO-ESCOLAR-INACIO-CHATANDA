<!doctype html>
<html lang="pt">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Gestão Escolar</title>
    <link rel="icon" type="image/png" href="{{ logo_escola() }}">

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
    <meta name="theme-color" content="#0f172a" />

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" crossorigin="anonymous" media="print" onload="this.media = 'all'" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous" />
    <link rel="stylesheet" href="{{ asset('template/assets/css/adminlte.css') }}" />

    <style>
        /* ✅ Fundo liso, sem halo azul */
        body {
            background-color: #f8fafc !important;
        }

        /* ═══════ SIDEBAR PREMIUM ═══════ */
        .sidebar-clean {
            background: #0f172a !important;
            border-right: 1px solid rgba(255, 255, 255, 0.08) !important;
            box-shadow: 4px 0 24px rgba(0, 0, 0, 0.2);
        }

        .sidebar-clean .brand-link {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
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
            position: relative;
        }
        .sidebar-clean .nav-header:not(:first-child)::before {
            content: '';
            position: absolute;
            top: 0;
            left: 1.5rem;
            right: 1.5rem;
            height: 1px;
            background: rgba(255, 255, 255, 0.06);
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

        /* ✅ #1 — Ícones com cor suave permanente (0.55) em repouso */
        .sidebar-clean .sidebar-link .nav-icon {
            font-size: 1.2rem;
            width: 28px;
            margin-right: 12px;
            text-align: center;
            color: var(--cor, #94a3b8);
            opacity: 0.55;
            transition: opacity 0.25s ease, transform 0.25s ease, text-shadow 0.25s ease;
        }

        .sidebar-clean .sidebar-link:hover {
            background: rgba(255, 255, 255, 0.06) !important;
            border-color: rgba(255, 255, 255, 0.10);
            transform: translateX(4px);
        }
        .sidebar-clean .sidebar-link:hover .nav-icon {
            opacity: 1;
            transform: scale(1.1);
        }

        .sidebar-clean .sidebar-link.active {
            background: linear-gradient(90deg, rgba(56, 189, 248, 0.12) 0%, rgba(56, 189, 248, 0.02) 100%) !important;
            color: #ffffff !important;
            font-weight: 700;
            border-color: rgba(56, 189, 248, 0.18);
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
            box-shadow: 0 0 8px rgba(56, 189, 248, 0.6);
        }

        .sidebar-clean .sidebar-link.active .nav-icon {
            opacity: 1;
            text-shadow: 0 0 6px var(--cor);
        }

        .sidebar-clean .sidebar-wrapper { -webkit-overflow-scrolling: touch; }
        .sidebar-clean .sidebar-wrapper::-webkit-scrollbar { width: 4px; }
        .sidebar-clean .sidebar-wrapper::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 4px;
        }

        .app-main > .app-content {
            padding-top: 1.5rem;
        }

        .header-divider {
            color: #cbd5e1;
            font-weight: 300;
            margin: 0 12px;
        }
        .header-context {
            color: #64748b;
            font-size: .85rem;
            font-weight: 500;
            letter-spacing: .3px;
        }

        .sidebar-toggle-btn {
            border-radius: 8px;
            transition: background 0.2s ease;
        }
        .sidebar-toggle-btn:hover {
            background: #f1f5f9;
        }

        .user-menu .nav-link { transition: color 0.2s ease; }
        .user-menu .nav-link:hover { color: #38bdf8 !important; }

        .user-menu .dropdown-menu {
            border: 1px solid #e2e8f0 !important;
        }
        .user-menu .user-header i {
            font-size: 3rem;
        }
        .user-menu .user-footer .btn-perfil {
            color: #475569;
            border-color: #e2e8f0;
            transition: all 0.2s ease;
            background: #fff;
        }
        .user-menu .user-footer .btn-perfil:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: #0f172a;
        }
        .user-menu .user-footer .btn-sair {
            transition: all 0.2s ease;
        }
        .user-menu .user-footer .btn-sair:hover {
            background: #fee2e2;
        }

        .footer-premium {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            padding: 1rem 1.5rem;
        }
        .footer-premium .footer-brand {
            display: flex;
            align-items: center;
            gap: .6rem;
        }
        .footer-premium .footer-brand img {
            height: 20px;
            width: auto;
            object-fit: contain;
            opacity: .7;
        }
        .footer-premium .footer-brand-text {
            font-weight: 700;
            font-size: .85rem;
            color: #475569;
            line-height: 1.2;
        }
        .footer-premium .footer-brand-sub {
            font-size: .7rem;
            color: #94a3b8;
            font-weight: 500;
        }
        .footer-premium .footer-meta {
            text-align: right;
            font-size: .75rem;
            color: #94a3b8;
            line-height: 1.4;
        }
        .footer-premium .footer-meta strong {
            color: #475569;
        }

        @media print {
            .app-sidebar, .app-header, .app-footer { display: none !important; }
            .app-main { margin-left: 0 !important; padding: 0 !important; }
            .app-content { padding: 0 !important; }
        }
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">

        {{-- HEADER --}}
        <nav class="app-header navbar navbar-expand bg-white shadow-sm border-bottom">
            <div class="container-fluid">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item">
                        <a class="nav-link text-dark sidebar-toggle-btn px-2" data-lte-toggle="sidebar" href="#" role="button" aria-label="Abrir/fechar menu">
                            <i class="bi bi-list fs-5"></i>
                        </a>
                    </li>
                    <li class="nav-item d-none d-md-block">
                        <span class="header-divider">|</span>
                        <span class="header-context">Sistema de Gestão Escolar</span>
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
                                <i class="bi bi-person-circle"></i>
                                <p>
                                    {{ Auth::user()->name }}
                                    <small>{{ ucfirst(Auth::user()->perfil ?? 'utilizador') }}</small>
                                </p>
                            </li>
                            <li class="user-footer p-3 d-flex justify-content-between">
                                <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-perfil border">
                                    <i class="bi bi-person me-1"></i> Perfil
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-sair border-0 text-danger bg-transparent">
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
                    <img src="{{ logo_escola() }}" alt="Gestão Escolar" class="brand-image" onerror="this.style.display='none'" />
                    <span class="brand-text">Gestão Escolar</span>
                </a>
            </div>

            <div class="sidebar-wrapper">
                <nav class="mt-2" aria-label="Menu principal">
                    <ul class="nav sidebar-menu flex-column"
                        data-lte-toggle="treeview"
                        data-accordion="false"
                        id="navigation">

                        @if(Auth::user()->perfil === 'admin')
                            <li class="nav-header">Sistema</li>
                            <li class="nav-item">
                                <a href="{{ route('configuracoes.edit') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('configuracoes.*') ? 'active' : '' }}"
                                   style="--cor:#e879f9">
                                    <i class="nav-icon bi bi-gear-fill"></i>
                                    <p>Configuração do Sistema</p>
                                </a>
                            </li>
                        @endif

                        <li class="nav-header">Início</li>
                        <li class="nav-item">
                            <a href="{{ route('dashboard') }}"
                               class="nav-link sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                               style="--cor:#38bdf8">
                                <i class="nav-icon bi bi-speedometer2"></i>
                                <p>Início</p>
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

                    </ul>
                </nav>
            </div>
        </aside>
        {{-- /SIDEBAR --}}

        {{-- APP MAIN --}}
        <main class="app-main">
            <div class="app-content">
                <div class="container-fluid">
                    {{ $slot }}
                </div>
            </div>
        </main>
        {{-- /APP MAIN --}}

        {{-- FOOTER --}}
        <footer class="app-footer bg-white border-top">
            <div class="footer-premium">
                <div class="footer-brand">
                    <img src="{{ logo_escola() }}" alt="" onerror="this.style.display='none'">
                    <div>
                        <div class="footer-brand-text">Gestão Escolar</div>
                        <div class="footer-brand-sub">Sistema Integrado de Gestão</div>
                    </div>
                </div>
                <div class="footer-meta">
                    <div><strong>© {{ date('Y') }}</strong> · Todos os direitos reservados</div>
                    <div>Versão 1.0</div>
                </div>
            </div>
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