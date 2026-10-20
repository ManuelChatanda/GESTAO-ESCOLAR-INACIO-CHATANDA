<x-app-layout>
    @php
        $perfil = Auth::user()->perfil;
        $isDirecao = Auth::user()->isDirecao();
        $isSecretaria = $perfil === 'secretaria';
        $isProfessor = Auth::user()->isProfessor();
    @endphp

    {{-- Cabeçalho --}}
    <div class="d-flex justify-content-between align-items-end flex-wrap mb-4 pb-3 border-bottom">
        <div>
            <h5 class="fw-semibold mb-0">Olá, {{ Auth::user()->name }}</h5>
            <small class="text-muted">
                {{ now()->locale('pt')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
            </small>
        </div>
        <small class="text-muted">{{ ucfirst(Auth::user()->perfil ?? 'Utilizador') }}</small>
    </div>

    {{-- Resumo --}}
    <div class="row g-3 mb-4">
        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('alunos.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#0d6efd">
                        <i class="bi bi-people"></i>
                        <div class="fino-num">{{ $totalAlunos }}</div>
                        <div class="fino-label">Alunos</div>
                    </div>
                </a>
            </div>
        @endif
        @if ($isDirecao || $isSecretaria || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('turmas.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#198754">
                        <i class="bi bi-building"></i>
                        <div class="fino-num">{{ $totalTurmas }}</div>
                        <div class="fino-label">Turmas</div>
                    </div>
                </a>
            </div>
        @endif
        @if ($isDirecao || $isProfessor)
            <div class="col-6 col-lg-3">
                <a href="{{ route('disciplinas.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#f59f00">
                        <i class="bi bi-book"></i>
                        <div class="fino-num">{{ $totalDisciplinas }}</div>
                        <div class="fino-label">Disciplinas</div>
                    </div>
                </a>
            </div>
        @endif
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('ano_lectivos.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#20c997">
                        <i class="bi bi-calendar3"></i>
                        <div class="fino-num">{{ $totalAnosLectivos }}</div>
                        <div class="fino-label">Anos lectivos</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('niveis.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#6610f2">
                        <i class="bi bi-layers"></i>
                        <div class="fino-num">{{ $totalNiveisEnsino }}</div>
                        <div class="fino-label">Níveis de ensino</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('classes.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#fd7e14">
                        <i class="bi bi-collection"></i>
                        <div class="fino-num">{{ $totalClasses }}</div>
                        <div class="fino-label">Classes</div>
                    </div>
                </a>
            </div>
            <div class="col-6 col-lg-3">
                <a href="{{ route('cursos.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#8b5cf6">
                        <i class="bi bi-mortarboard-fill"></i>
                        <div class="fino-num">{{ $totalCursos }}</div>
                        <div class="fino-label">Cursos</div>
                    </div>
                </a>
            </div>
        @endif

        {{-- 💰 Valores das Taxas --}}
        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('valores.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#ffc107">
                        <i class="bi bi-cash-stack"></i>
                        <div class="fino-num">💰</div>
                        <div class="fino-label">Valores das Taxas</div>
                        <div class="small text-muted mt-1">
                            Configurar por classe
                        </div>
                    </div>
                </a>
            </div>
        @endif

        @if ($isDirecao)
            <div class="col-6 col-lg-3">
                <a href="{{ route('users.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#0dcaf0">
                        <i class="bi bi-person-badge-fill"></i>
                        <div class="fino-num">{{ $totalUtilizadores }}</div>
                        <div class="fino-label">Utilizadores</div>
                    </div>
                </a>
            </div>
        @endif
        @if ($isDirecao || $isSecretaria)
            <div class="col-6 col-lg-3">
                <a href="{{ route('financeiro.index') }}" class="text-decoration-none">
                    <div class="fino-card" style="--cor:#dc3545">
                        <i class="bi bi-cash-coin"></i>
                        <div class="fino-num">{{ $totalMensalidades }}</div>
                        <div class="fino-label">Mensalidades pendentes</div>
                        <div class="small fw-semibold text-danger mt-1">
                            {{ number_format($totalMensalidadesValorPendenteCentimos / 100, 2, ',', '.') }} Kz em dívida
                        </div>
                        <div class="small text-muted">{{ $totalMensalidadesAtrasadas }} vencida(s)</div>
                        @foreach ($mensalidadesVencidasAlerta as $mensalidade)
                            <div class="small text-danger mt-1">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                                {{ $mensalidade->matricula->aluno->nome_completo ?? 'Aluno' }}:
                                {{ number_format($mensalidade->saldo_pendente_centimos / 100, 2, ',', '.') }} Kz vencidos
                            </div>
                        @endforeach
                    </div>
                </a>
            </div>
        @endif
    </div>

    <style>
        .fino-card {
            position: relative;
            background: #fff;
            border: 1px solid #e9ecef;
            border-top: 3px solid var(--cor);
            border-radius: 8px;
            padding: 1rem 1.1rem;
            height: 100%;
            transition: box-shadow .15s ease;
        }
        .fino-card:hover { box-shadow: 0 2px 10px rgba(0,0,0,.07); }
        .fino-card i {
            position: absolute;
            top: .9rem;
            right: 1rem;
            font-size: 1.1rem;
            color: var(--cor);
            opacity: .8;
        }
        .fino-num {
            font-size: 1.75rem;
            font-weight: 600;
            line-height: 1.1;
            color: var(--cor);
        }
        .fino-label {
            font-size: .8rem;
            color: #6c757d;
            margin-top: .15rem;
        }
    </style>
</x-app-layout>