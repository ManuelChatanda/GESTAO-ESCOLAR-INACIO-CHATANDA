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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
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
            min-height: 72px;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: .75rem;
            text-decoration: none;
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
            color: #9fb0c7 !important;
            font-size: .68rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            padding: 1.2rem 1.25rem .4rem !important;
            position: relative;
        }
        .sidebar-clean .nav-header:not(:first-child)::before {
            content: '';
            position: absolute;
            top: 0;
            left: 1.25rem;
            right: 1.25rem;
            height: 1px;
            background: rgba(255, 255, 255, 0.06);
        }

        .sidebar-clean .sidebar-link {
            display: flex;
            align-items: center;
            position: relative;
            min-height: 42px;
            margin: 2px 10px;
            padding: 9px 12px !important;
            border-radius: 9px;
            color: #d7e0ec !important;
            transition: background-color 0.18s ease, color 0.18s ease;
            border: 1px solid transparent;
        }
        
        .sidebar-clean .sidebar-link p {
            margin: 0;
            font-size: .9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            flex: 1;
            color: inherit !important;
        }

        .sidebar-clean .sidebar-link .nav-icon {
            font-size: 1.05rem;
            width: 24px;
            margin-right: 10px;
            text-align: center;
            color: #9fb0c7;
            transition: color 0.18s ease;
        }

        .sidebar-clean .sidebar-link:hover {
            background: rgba(255, 255, 255, 0.07) !important;
            color: #ffffff !important;
        }
        .sidebar-clean .sidebar-link:hover .nav-icon {
            color: #7dd3fc;
        }

        .sidebar-clean .sidebar-link.active {
            background: rgba(14, 165, 233, 0.16) !important;
            color: #ffffff !important;
            border-color: rgba(125, 211, 252, 0.2);
        }
        
        .sidebar-clean .sidebar-link.active::before {
            content: '';
            position: absolute;
            left: -10px;
            top: 50%;
            transform: translateY(-50%);
            height: 22px;
            width: 3px;
            border-radius: 0 3px 3px 0;
            background: #38bdf8;
        }

        .sidebar-clean .sidebar-link.active .nav-icon {
            color: #7dd3fc;
        }

        .sidebar-clean .sidebar-link:focus-visible {
            outline: 2px solid #7dd3fc;
            outline-offset: 1px;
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
    <link rel="stylesheet" href="{{ asset('css/gestao-ui.css') }}" />
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">

        {{-- HEADER --}}
        <nav class="app-header navbar navbar-expand bg-white shadow-sm border-bottom">
            <div class="container-fluid">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item">
                        <a class="nav-link text-dark sidebar-toggle-btn px-2" data-lte-toggle="sidebar" href="#" role="button" aria-label="Abrir/fechar menu" aria-controls="navigation">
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
                        <a href="#" class="nav-link dropdown-toggle text-dark fw-semibold" data-bs-toggle="dropdown" aria-label="Menu do utilizador">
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
                            <li class="nav-header">Administração</li>
                            <li class="nav-item">
                                <a href="{{ route('configuracoes.edit') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('configuracoes.*') ? 'active' : '' }}"
                                   style="--cor:#e879f9">
                                    <i class="nav-icon bi bi-gear-fill"></i>
                                    <p>Dados da escola</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('modelos-documentos.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('modelos-documentos.*') ? 'active' : '' }}"
                                   style="--cor:#38bdf8">
                                    <i class="nav-icon bi bi-palette"></i>
                                    <p>Modelos de documentos</p>
                                </a>
                            </li>
                        @endif

                        <li class="nav-header">Visão geral</li>
                        <li class="nav-item">
                            <a href="{{ route('dashboard') }}"
                               class="nav-link sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                               style="--cor:#38bdf8">
                                <i class="nav-icon bi bi-speedometer2"></i>
                                <p>Painel inicial</p>
                            </a>
                        </li>

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao']))
                            <li class="nav-header">Preparação da escola</li>
                            <li class="nav-item">
                                <a href="{{ route('ano_lectivos.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('ano_lectivos.*') ? 'active' : '' }}"
                                   style="--cor:#22d3ee">
                                    <i class="nav-icon bi bi-calendar-range-fill"></i>
                                    <p>Anos letivos</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('niveis.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('niveis.*') ? 'active' : '' }}"
                                   style="--cor:#fb923c">
                                    <i class="nav-icon bi bi-layers-fill"></i>
                                    <p>Níveis de ensino</p>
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

                        <li class="nav-header">Turmas e horários</li>
                        <li class="nav-item">
                            <a href="{{ route('turmas.index') }}"
                               class="nav-link sidebar-link {{ request()->routeIs('turmas.*') ? 'active' : '' }}"
                               style="--cor:#4ade80">
                                <i class="nav-icon bi bi-building"></i>
                                <p>{{ Auth::user()->perfil === 'professor' ? 'As minhas turmas' : 'Turmas' }}</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('horarios.index') }}"
                               class="nav-link sidebar-link {{ request()->routeIs('horarios.*') ? 'active' : '' }}"
                               style="--cor:#22d3ee">
                                <i class="nav-icon bi bi-calendar-week"></i>
                                <p>Horários</p>
                            </a>
                        </li>

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                            <li class="nav-header">
                                {{ Auth::user()->perfil === 'secretaria' ? 'Atendimento e matrículas' : 'Alunos e matrículas' }}
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('alunos.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('alunos.*') ? 'active' : '' }}"
                                   style="--cor:#60a5fa">
                                    <i class="nav-icon bi bi-people"></i>
                                    <p>Alunos</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('documentos-escolares.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('documentos-escolares.*') ? 'active' : '' }}"
                                   style="--cor:#c084fc">
                                    <i class="nav-icon bi bi-file-earmark-person"></i>
                                    <p>Documentos escolares</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('matriculas.create') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('matriculas.create', 'matriculas.store', 'matriculas.show', 'matriculas.transferir.*') ? 'active' : '' }}"
                                   style="--cor:#34d399">
                                    <i class="nav-icon bi bi-person-plus"></i>
                                    <p>Matricular aluno</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{ route('matriculas.renovacao-lote') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('matriculas.renovacao-lote*', 'matriculas.renovar.*') ? 'active' : '' }}"
                                   style="--cor:#f59e0b">
                                    <i class="nav-icon bi bi-arrow-repeat"></i>
                                    <p>Renovar matrículas</p>
                                </a>
                            </li>
                        @endif

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                            <li class="nav-header">Financeiro e acompanhamento</li>

                            {{-- ✅ NOVO: Dashboard financeiro dedicado --}}
                            <li class="nav-item">
                                <a href="{{ route('financeiro.dashboard') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('financeiro.dashboard') ? 'active' : '' }}"
                                   style="--cor:#22c55e">
                                    <i class="nav-icon bi bi-graph-up-arrow"></i>
                                    <p>Dashboard financeiro</p>
                                </a>
                            </li>

                            <li class="nav-item">
                                <a href="{{ route('financeiro.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('financeiro.index') || (request()->routeIs('financeiro.*') && !request()->routeIs('financeiro.dashboard') && !request()->routeIs('financeiro.relatorios*') && !request()->routeIs('financeiro.por-tipo*')) ? 'active' : '' }}"
                                   style="--cor:#f87171">
                                    <i class="nav-icon bi bi-cash-coin"></i>
                                    <p>Cobranças e pagamentos</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('financeiro.relatorios') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('financeiro.relatorios*') ? 'active' : '' }}"
                                   style="--cor:#fb923c">
                                    <i class="nav-icon bi bi-bar-chart-line"></i>
                                    <p>Relatórios financeiros</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('financeiro.por-tipo') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('financeiro.por-tipo*') ? 'active' : '' }}"
                                   style="--cor:#8b5cf6">
                                    <i class="nav-icon bi bi-pie-chart-fill"></i>
                                    <p>Totais por tipo</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('alertas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('alertas.*') ? 'active' : '' }}"
                                   style="--cor:#facc15">
                                    <i class="nav-icon bi bi-bell"></i>
                                    <p>Alertas @if(($alertasNaoLidos ?? 0) > 0)<span class="badge rounded-pill bg-danger ms-auto">{{ $alertasNaoLidos }}</span>@endif</p>
                                </a>
                            </li>
                        @endif

                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'professor', 'secretaria']))
                            <li class="nav-header">
                                @if(Auth::user()->perfil === 'professor')
                                    Trabalho pedagógico
                                @elseif(Auth::user()->perfil === 'secretaria')
                                    Pautas e documentos
                                @else
                                    Avaliação e resultados
                                @endif
                            </li>
                        @endif
                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'professor']))
                            <li class="nav-item">
                                <a href="{{ route('notas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('notas.*') ? 'active' : '' }}"
                                   style="--cor:#fbbf24">
                                    <i class="nav-icon bi bi-clipboard-check"></i>
                                    <p>Lançar notas (Mini-Pauta)</p>
                                </a>
                            </li>
                        @endif
                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'professor']))
                            <li class="nav-item">
                                <a href="{{ route('presencas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('presencas.index', 'presencas.store') ? 'active' : '' }}"
                                   style="--cor:#a78bfa">
                                    <i class="nav-icon bi bi-person-check"></i>
                                    <p>Registar chamada</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('presencas.relatorio') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('presencas.relatorio*') ? 'active' : '' }}"
                                   style="--cor:#a78bfa">
                                    <i class="nav-icon bi bi-graph-up"></i>
                                    <p>Relatório de assiduidade</p>
                                </a>
                            </li>
                        @endif
                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                            <li class="nav-item">
                                <a href="{{ route('pautas.index') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('pautas.index', 'pautas.pdf') ? 'active' : '' }}"
                                   style="--cor:#f87171">
                                    <i class="nav-icon bi bi-file-earmark-text"></i>
                                    <p>Pauta geral (PDF)</p>
                                </a>
                            </li>
                        @endif
                        @if(in_array(Auth::user()->perfil, ['admin', 'direcao']))
                            <li class="nav-item">
                                <a href="{{ route('pautas.resultado-anual') }}"
                                   class="nav-link sidebar-link {{ request()->routeIs('pautas.resultado-anual*') ? 'active' : '' }}"
                                   style="--cor:#38bdf8">
                                    <i class="nav-icon bi bi-check2-square"></i>
                                    <p>Confirmar resultados anuais</p>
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

        document.querySelectorAll('.app-sidebar .sidebar-link').forEach((link) => {
          link.addEventListener('click', () => {
            if (window.innerWidth <= 991.98) {
              document.body.classList.remove('sidebar-open');
            }
          });
        });
      });
    </script>
</body>
</html>