<x-app-layout>
    @php
        $formatarAOA = fn (int $centimos) => number_format($centimos / 100, 2, ',', '.') . ' Kz';
        $rotulosMetodos = [
            'dinheiro' => 'Dinheiro',
            'transferencia' => 'Transferência',
            'multicaixa' => 'Multicaixa / TPA',
            'deposito' => 'Depósito',
        ];
    @endphp

    <div class="finance-heading">
        <div>
            <p class="directory-eyebrow"><i class="bi bi-cash-coin"></i> Cobranças e pagamentos</p>
            <h1>Gestão Financeira</h1>
            <p class="text-muted mb-0">Cobranças, recebimentos, despesas e controlo de caixa em kwanzas.</p>
        </div>
    </div>

    <section class="card finance-filter-card mb-4" aria-labelledby="finance-filters-title">
        <div class="card-body">
            <div class="directory-filter-title">
                <div>
                    <h2 id="finance-filters-title"><i class="bi bi-funnel"></i> Localizar cobranças</h2>
                    <p>Pesquise pelo aluno e limite os resultados a uma turma, período ou tipo.</p>
                </div>
                @if (request()->hasAny(['pesquisa', 'turma_id', 'estado_divida']) || request('tipo'))
                    <a href="{{ route('financeiro.index', ['mes' => $mes, 'ano' => $ano]) }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Limpar filtros
                    </a>
                @endif
            </div>
            <form method="GET" action="{{ route('financeiro.index') }}" class="row g-3">
                <div class="col-12 col-md-6 col-xl-3">
                    <label class="form-label" for="finance-pesquisa">Aluno</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input id="finance-pesquisa" type="search" name="pesquisa" value="{{ request('pesquisa') }}"
                               class="form-control" placeholder="Nome, matrícula ou BI">
                    </div>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="finance-turma">Turma</label>
                    <select id="finance-turma" name="turma_id" class="form-select">
                        <option value="">Todas</option>
                        @foreach ($turmas as $turma)
                            <option value="{{ $turma->id }}" @selected(request('turma_id') == $turma->id)>
                                {{ $turma->nome }} — {{ $turma->classe->nome ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="finance-estado">Dívidas</label>
                    <select id="finance-estado" name="estado_divida" class="form-select">
                        <option value="abertas" @selected(request('estado_divida', 'abertas') === 'abertas')>Todas em aberto</option>
                        <option value="vencidas" @selected(request('estado_divida') === 'vencidas')>Vencidas</option>
                        <option value="por_vencer" @selected(request('estado_divida') === 'por_vencer')>Por vencer</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-1">
                    <label class="form-label" for="finance-mes">Mês</label>
                    <select id="finance-mes" name="mes" class="form-select">
                    @foreach ($meses as $numero => $nome)
                        <option value="{{ $numero }}" @selected($mes === $numero)>{{ $nome }}</option>
                    @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="finance-ano">Ano</label>
                    <input id="finance-ano" type="number" name="ano" class="form-control" value="{{ $ano }}" min="2000" max="2100">
                </div>
                <div class="col-6 col-md-3 col-xl-2">
                    <label class="form-label" for="finance-tipo">Tipo de cobrança</label>
                    <select id="finance-tipo" name="tipo" class="form-select">
                        <option value="">Propinas e taxas</option>
                        <option value="propina" @selected(request('tipo') === 'propina')>Propinas</option>
                        <option value="taxa" @selected(request('tipo') === 'taxa')>Taxas</option>
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Aplicar filtros</button>
                </div>
            </form>
        </div>
    </section>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session('erro'))
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            {{ session('erro') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
        </div>
    @endif

    <div class="row g-3 mb-4">
        @foreach ([
            ['label' => 'Recebido no período', 'value' => $formatarAOA($totalRecebidoCentimos), 'icon' => 'bi-cash-stack', 'color' => '#198754'],
            ['label' => 'Despesas no período', 'value' => $formatarAOA($totalDespesasCentimos), 'icon' => 'bi-receipt', 'color' => '#dc3545'],
            ['label' => 'Saldo líquido do período', 'value' => $formatarAOA($totalRecebidoCentimos - $totalDespesasCentimos), 'icon' => 'bi-wallet2', 'color' => '#0d6efd'],
            ['label' => 'Em dívida', 'value' => $formatarAOA($saldoEmAbertoCentimos), 'icon' => 'bi-exclamation-circle', 'color' => '#fd7e14'],
        ] as $cartao)
            <div class="col-6 col-xl-3">
                <div class="card h-100 border-0 shadow-sm border-start border-4" style="border-color:{{ $cartao['color'] }}!important">
                    <div class="card-body">
                        <div class="small text-muted">{{ $cartao['label'] }}</div>
                        <div class="fs-5 fw-semibold">{{ $cartao['value'] }}</div>
                        <i class="bi {{ $cartao['icon'] }} position-absolute top-0 end-0 m-3 fs-4 opacity-50"
                           style="color:{{ $cartao['color'] }}"></i>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="small text-muted mb-3">
        {{ $quantidadeEmAberto }} cobrança(s) com saldo por pagar · {{ $quantidadeAtrasadas }} vencida(s).
        O saldo líquido é calculado como recebimentos menos despesas no período seleccionado.
    </div>

    <div class="card mb-4 border-0 bg-light">
        <div class="card-body">
            <h3 class="fs-6 mb-2">Como usar o módulo financeiro</h3>
            <p class="text-muted small mb-3">
                Emita a cobrança do mês para uma turma ou para um aluno específico; depois, registe cada valor recebido na linha do aluno.
                Consulte as dívidas para acompanhar saldos e registe separadamente os gastos da escola.
            </p>
            <nav class="d-flex flex-wrap gap-2" aria-label="Secções financeiras">
                <a class="btn btn-sm btn-outline-primary" href="#cobrancas">1. Cobranças e recebimentos</a>
                <a class="btn btn-sm btn-outline-danger" href="#dividas">2. Dívidas</a>
                <a class="btn btn-sm btn-outline-secondary" href="#despesas">3. Despesas</a>
                <a class="btn btn-sm btn-outline-success" href="#movimentos">4. Histórico de movimentos</a>
                <a class="btn btn-sm btn-outline-dark" href="{{ route('financeiro.fecho-caixa.index') }}">Abertura / fecho de caixa</a>
                <a class="btn btn-sm btn-outline-dark" href="{{ route('financeiro.conciliacao') }}">Reconciliação</a>
            </nav>
            <form method="GET" action="{{ route('financeiro.exportacao-contabil') }}" class="row g-2 align-items-end mt-2">
                <div class="col-auto">
                    <label class="form-label small mb-1" for="export-data-inicio">Exportação contabilística — início</label>
                    <input class="form-control form-control-sm" id="export-data-inicio" type="date" name="data_inicio"
                           value="{{ now()->startOfMonth()->toDateString() }}" required>
                </div>
                <div class="col-auto">
                    <label class="form-label small mb-1" for="export-data-fim">Fim</label>
                    <input class="form-control form-control-sm" id="export-data-fim" type="date" name="data_fim"
                           value="{{ today()->toDateString() }}" required>
                </div>
                <div class="col-auto">
                    <button class="btn btn-sm btn-outline-success" type="submit">Exportar CSV</button>
                </div>
            </form>
        </div>
    </div>

    @if ($quantidadeAtrasadas > 0)
        <div class="alert alert-warning" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Existem cobranças vencidas.</strong>
            Consulte a secção <a href="#dividas" class="alert-link">Dívidas</a> para ver os alunos e saldos.
        </div>
    @endif

    {{-- ============================================================= --}}
    {{-- 1. COBRANÇAS E RECEBIMENTOS — AGRUPADAS POR TURMA → ALUNO   --}}
    {{-- ============================================================= --}}
    <section id="cobrancas" class="mb-4">
        <div class="mb-3">
            <h3 class="fs-5 mb-1">1. Cobranças e recebimentos</h3>
            <p class="text-muted small mb-0">
                Primeiro emita as mensalidades. Para receber, expanda o aluno e escolha
                <strong>Registar recebimento</strong> em cada cobrança.
            </p>
        </div>

        <div class="card mb-4">
            <div class="card-header"><strong>Emitir cobranças mensais</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('financeiro.mensalidades.emitir') }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Turma activa</label>
                        <select class="form-select" id="turma_id" name="turma_id" required>
                            <option value="">Seleciona a turma</option>
                            @foreach ($turmas as $turma)
                                <option value="{{ $turma->id }}">{{ $turma->nome }} ({{ $turma->classe->nome ?? '' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Aluno (Opcional)</label>
                        <select class="form-select" id="matricula_id" name="matricula_id">
                            <option value="">Todos os alunos da turma</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Ano</label>
                        <input class="form-control" type="number" name="ano" value="{{ $ano }}" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Valor (Kz)</label>
                        <input class="form-control" type="number" name="valor" min="0.01" step="0.01" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Data de vencimento</label>
                        <input class="form-control" type="date" name="data_vencimento" value="{{ now()->endOfMonth()->format('Y-m-d') }}" required>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label d-block">Meses a Cobrar</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($meses as $num => $nome)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="meses[]" value="{{ $num }}" id="mes_{{ $num }}">
                                    <label class="form-check-label" for="mes_{{ $num }}">{{ $nome }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Emitir cobranças</button>
                    </div>
                </form>
            </div>
        </div>

        @php
            $mensalidadesPorTurma = $mensalidades->getCollection()
                ->groupBy(fn ($m) => $m->matricula->turma_id ?? 0)
                ->map(function ($itemsTurma) {
                    $primeira = $itemsTurma->first();
                    $alunos = $itemsTurma
                        ->groupBy('matricula_id')
                        ->map(function ($items) {
                            $primeira = $items->first();
                            return [
                                'aluno' => $primeira->matricula->aluno,
                                'turma' => $primeira->matricula->turma,
                                'itens' => $items,
                                'total_cobrado' => $items->sum(fn ($m) => (float) $m->valor),
                                'total_pago' => $items->sum(fn ($m) => (float) ($m->pagamentos_sum_valor_pago ?? 0)),
                                'total_saldo' => $items->sum(fn ($m) => (float) $m->saldo_centimos) / 100,
                                'tem_atraso' => $items->contains(fn ($m) => $m->data_vencimento->lt(today()) && $m->saldo_centimos > 0 && $m->estado !== 'cancelada'),
                            ];
                        })
                        ->sortBy('aluno.nome_completo');

                    return [
                        'turma' => $primeira->matricula->turma,
                        'alunos' => $alunos,
                        'total_cobrado' => $itemsTurma->sum(fn ($m) => (float) $m->valor),
                        'total_pago' => $itemsTurma->sum(fn ($m) => (float) ($m->pagamentos_sum_valor_pago ?? 0)),
                        'total_saldo' => $itemsTurma->sum(fn ($m) => (float) $m->saldo_centimos) / 100,
                        'total_alunos' => $alunos->count(),
                        'total_cobrancas' => $itemsTurma->count(),
                    ];
                })
                ->sortBy(fn ($item) => $item['turma']?->nome ?? 'ZZZ');
        @endphp

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <strong>Mensalidades de {{ $meses[$mes] }} {{ $ano }}</strong>
                <span class="small text-muted">
                    {{ $mensalidadesPorTurma->count() }} turma(s) · {{ $mensalidades->total() }} cobrança(s)
                </span>
            </div>
            <div class="card-body p-0">
                @forelse ($mensalidadesPorTurma as $grupoTurma)
                    <div class="turma-cobranca-header">
                        <div class="d-flex align-items-center gap-3 flex-grow-1 flex-wrap">
                            <div class="turma-icon">
                                <i class="bi bi-mortarboard-fill"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="turma-nome">
                                    {{ $grupoTurma['turma']?->nome ?? 'Sem turma' }}
                                    @if($grupoTurma['turma']?->classe)
                                        <span class="text-muted fw-normal">· {{ $grupoTurma['turma']->classe->nome }}</span>
                                    @endif
                                </div>
                                <div class="small text-muted">
                                    {{ $grupoTurma['total_alunos'] }} aluno(s) · {{ $grupoTurma['total_cobrancas'] }} cobrança(s)
                                </div>
                            </div>
                            <div class="d-flex gap-4 text-end small">
                                <div>
                                    <div class="text-muted">Cobrado</div>
                                    <div class="fw-semibold">{{ number_format($grupoTurma['total_cobrado'], 2, ',', '.') }} Kz</div>
                                </div>
                                <div>
                                    <div class="text-muted">Pago</div>
                                    <div class="fw-semibold text-success">{{ number_format($grupoTurma['total_pago'], 2, ',', '.') }} Kz</div>
                                </div>
                                <div>
                                    <div class="text-muted">Saldo</div>
                                    <div class="fw-bold {{ $grupoTurma['total_saldo'] > 0 ? 'text-danger' : 'text-success' }}">
                                        {{ number_format($grupoTurma['total_saldo'], 2, ',', '.') }} Kz
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @foreach ($grupoTurma['alunos'] as $grupo)
                        <details class="aluno-cobranca-grupo">
                            <summary class="aluno-cobranca-summary">
                                <div class="d-flex align-items-center gap-3 flex-grow-1 flex-wrap">
                                    <div class="aluno-avatar">
                                        {{ strtoupper(mb_substr($grupo['aluno']->nome_completo, 0, 1)) }}
                                    </div>
                                    <div class="flex-grow-1">
                                        <a href="{{ route('financeiro.alunos.extrato', $grupo['aluno']) }}"
                                           class="aluno-nome" onclick="event.stopPropagation()">
                                            {{ $grupo['aluno']->nome_completo }}
                                        </a>
                                        <div class="small text-muted">
                                            {{ $grupo['aluno']->numero_matricula }}
                                            · {{ $grupo['itens']->count() }} cobrança(s)
                                        </div>
                                    </div>
                                    <div class="d-flex gap-3 text-end small">
                                        <div>
                                            <div class="text-muted">Cobrado</div>
                                            <div class="fw-semibold">{{ number_format($grupo['total_cobrado'], 2, ',', '.') }} Kz</div>
                                        </div>
                                        <div>
                                            <div class="text-muted">Pago</div>
                                            <div class="fw-semibold text-success">{{ number_format($grupo['total_pago'], 2, ',', '.') }} Kz</div>
                                        </div>
                                        <div>
                                            <div class="text-muted">Saldo</div>
                                            <div class="fw-semibold {{ $grupo['total_saldo'] > 0 ? 'text-danger' : 'text-success' }}">
                                                {{ number_format($grupo['total_saldo'], 2, ',', '.') }} Kz
                                            </div>
                                        </div>
                                        @if($grupo['tem_atraso'])
                                            <div class="align-self-center">
                                                <span class="badge text-bg-danger">Atraso</span>
                                            </div>
                                        @endif
                                    </div>
                                    <i class="bi bi-chevron-down aluno-cobranca-chevron"></i>
                                </div>
                            </summary>

                            <div class="aluno-cobranca-detalhes">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Referência</th>
                                            <th>Vencimento</th>
                                            <th class="text-end">Valor</th>
                                            <th class="text-end">Pago</th>
                                            <th class="text-end">Saldo</th>
                                            <th class="text-center">Estado</th>
                                            <th class="text-end">Acção</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($grupo['itens'] as $mensalidade)
                                            @php
                                                $saldoItem = $mensalidade->saldo_centimos;
                                                $pagoItem = $financeiro->centimos($mensalidade->pagamentos_sum_valor_pago ?? 0);
                                                // ✅ NOVO — verificar cancelada primeiro
                                                $estadoItem = $mensalidade->estado === 'cancelada' ? 'cancelada'
                                                    : ($mensalidade->estado === 'isento' ? 'isento'
                                                    : ($saldoItem === 0 ? 'pago'
                                                    : ($mensalidade->data_vencimento->lt(today()) ? 'atrasado' : 'pendente')));
                                            @endphp
                                            <tr>
                                                <td>
                                                    <span class="badge text-bg-light border">
                                                        {{ (new \App\Models\Mensalidade(['tipo' => $mensalidade->tipo]))->labelTipo() }}
                                                    </span>
                                                    <div class="small text-muted">{{ $mensalidade->descricao }}</div>
                                                </td>
                                                <td>{{ $mensalidade->data_vencimento->format('d/m/Y') }}</td>
                                                <td class="text-end">{{ $formatarAOA($financeiro->centimos($mensalidade->valor)) }}</td>
                                                <td class="text-end">{{ $formatarAOA($pagoItem) }}</td>
                                                <td class="text-end fw-semibold {{ $estadoItem === 'cancelada' ? 'text-decoration-line-through text-muted' : '' }}">
                                                    {{ $formatarAOA($saldoItem) }}
                                                </td>
                                                <td class="text-center">
                                                    @if ($estadoItem === 'pago')
                                                        <span class="badge text-bg-success">Pago</span>
                                                    @elseif ($estadoItem === 'cancelada')
                                                        <span class="badge text-bg-secondary">Cancelada</span>
                                                    @elseif ($estadoItem === 'isento')
                                                        <span class="badge text-bg-secondary">Isento</span>
                                                    @elseif ($estadoItem === 'atrasado')
                                                        <span class="badge text-bg-danger">Atrasado</span>
                                                    @else
                                                        <span class="badge text-bg-warning">Pendente</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    {{-- ✅ NOVO — Cancelar cobrança --}}
                                                    @if ($estadoItem === 'cancelada')
                                                        <span class="text-muted small">—</span>
                                                    @elseif ($saldoItem > 0 && $estadoItem !== 'isento')
                                                        <div class="d-flex gap-1 justify-content-end">
                                                            <details class="finance-payment-details">
                                                                <summary class="btn btn-sm btn-outline-primary">Registar</summary>
                                                                @include('financeiro.partials.payment-form', ['mensalidade' => $mensalidade, 'saldo' => $saldoItem])
                                                            </details>

                                                            @if ($pagoItem === 0)
                                                                <form method="POST"
                                                                      action="{{ route('financeiro.mensalidades.cancelar', $mensalidade) }}"
                                                                      onsubmit="return confirm('Cancelar esta cobrança de {{ number_format($mensalidade->valor, 2, ',', '.') }} Kz?\n\nEsta acção não pode ser desfeita.');"
                                                                      class="d-inline">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancelar cobrança">
                                                                        <i class="bi bi-x-lg"></i>
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endforeach
                @empty
                    <div class="directory-empty-state p-4">
                        <span><i class="bi bi-search"></i></span>
                        <strong>Nenhuma cobrança encontrada para {{ $meses[$mes] }} {{ $ano }}.</strong>
                        <p>Experimente alterar o aluno, a turma, o mês ou o tipo de cobrança.</p>
                    </div>
                @endforelse
            </div>
            @if($mensalidades->hasPages())
                <div class="card-footer">{{ $mensalidades->links() }}</div>
            @endif
        </div>
    </section>

    {{-- ============================================================= --}}
    {{-- 2. DÍVIDAS — AGRUPADAS POR TURMA → ALUNO                     --}}
    {{-- ============================================================= --}}
    <section id="dividas" class="mb-4">
        @php
            $dividasPorTurma = $dividasAbertas->getCollection()
                ->groupBy(fn ($d) => $d->matricula->turma_id ?? 0)
                ->map(function ($itemsTurma) {
                    $primeira = $itemsTurma->first();
                    $alunos = $itemsTurma
                        ->groupBy('matricula_id')
                        ->map(function ($items) {
                            $primeira = $items->first();
                            return [
                                'aluno' => $primeira->matricula->aluno,
                                'turma' => $primeira->matricula->turma,
                                'itens' => $items,
                                'total_saldo' => $items->sum(fn ($d) => (float) $d->saldo_centimos) / 100,
                                'tem_vencida' => $items->contains(fn ($d) => $d->data_vencimento->lt(today())),
                            ];
                        })
                        ->sortByDesc('total_saldo');

                    return [
                        'turma' => $primeira->matricula->turma,
                        'alunos' => $alunos,
                        'total_saldo' => $itemsTurma->sum(fn ($d) => (float) $d->saldo_centimos) / 100,
                        'total_alunos' => $alunos->count(),
                        'total_dividas' => $itemsTurma->count(),
                    ];
                })
                ->sortByDesc('total_saldo');
        @endphp

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>2. Dívidas — todos os períodos</strong>
                <span class="badge text-bg-danger">{{ $quantidadeEmAberto }} cobrança(s) · {{ $dividasPorTurma->count() }} turma(s)</span>
            </div>
            <div class="card-body p-0">
                @forelse ($dividasPorTurma as $grupoTurma)
                    <div class="turma-cobranca-header turma-cobranca-header-danger">
                        <div class="d-flex align-items-center gap-3 flex-grow-1 flex-wrap">
                            <div class="turma-icon turma-icon-danger">
                                <i class="bi bi-exclamation-triangle-fill"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="turma-nome">
                                    {{ $grupoTurma['turma']?->nome ?? 'Sem turma' }}
                                    @if($grupoTurma['turma']?->classe)
                                        <span class="text-muted fw-normal">· {{ $grupoTurma['turma']->classe->nome }}</span>
                                    @endif
                                </div>
                                <div class="small text-muted">
                                    {{ $grupoTurma['total_alunos'] }} aluno(s) · {{ $grupoTurma['total_dividas'] }} dívida(s)
                                </div>
                            </div>
                            <div class="d-flex gap-3 text-end small">
                                <div>
                                    <div class="text-muted">Saldo em dívida</div>
                                    <div class="fw-bold text-danger fs-6">{{ number_format($grupoTurma['total_saldo'], 2, ',', '.') }} Kz</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @foreach ($grupoTurma['alunos'] as $grupo)
                        <details class="aluno-cobranca-grupo">
                            <summary class="aluno-cobranca-summary">
                                <div class="d-flex align-items-center gap-3 flex-grow-1 flex-wrap">
                                    <div class="aluno-avatar aluno-avatar-danger">
                                        {{ strtoupper(mb_substr($grupo['aluno']->nome_completo, 0, 1)) }}
                                    </div>
                                    <div class="flex-grow-1">
                                        <a href="{{ route('financeiro.alunos.extrato', $grupo['aluno']) }}"
                                           class="aluno-nome" onclick="event.stopPropagation()">
                                            {{ $grupo['aluno']->nome_completo }}
                                        </a>
                                        <div class="small text-muted">
                                            {{ $grupo['aluno']->numero_matricula }}
                                            · {{ $grupo['itens']->count() }} dívida(s)
                                        </div>
                                    </div>
                                    <div class="d-flex gap-3 text-end small align-items-center">
                                        <div>
                                            <div class="text-muted">Saldo em dívida</div>
                                            <div class="fw-bold text-danger fs-6">{{ number_format($grupo['total_saldo'], 2, ',', '.') }} Kz</div>
                                        </div>
                                        @if($grupo['tem_vencida'])
                                            <span class="badge text-bg-danger">Vencida</span>
                                        @endif
                                    </div>
                                    <i class="bi bi-chevron-down aluno-cobranca-chevron"></i>
                                </div>
                            </summary>

                            <div class="aluno-cobranca-detalhes">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Referência</th>
                                            <th>Vencimento</th>
                                            <th class="text-end">Cobrado</th>
                                            <th class="text-end">Pago</th>
                                            <th class="text-end">Saldo</th>
                                            <th class="text-center">Estado</th>
                                            <th class="text-end">Acção</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($grupo['itens'] as $divida)
                                            @php
                                                $saldoItem = $divida->saldo_centimos;
                                                $pagoItem = $financeiro->centimos($divida->pagamentos_sum_valor_pago ?? 0);
                                                $vencida = $divida->data_vencimento->lt(today());
                                            @endphp
                                            <tr>
                                                <td>
                                                    <span class="badge text-bg-light border">
                                                        {{ (new \App\Models\Mensalidade(['tipo' => $divida->tipo]))->labelTipo() }}
                                                    </span>
                                                    <div class="small text-muted">{{ $divida->descricao }}</div>
                                                </td>
                                                <td>{{ $divida->data_vencimento->format('d/m/Y') }}</td>
                                                <td class="text-end">{{ $formatarAOA($financeiro->centimos($divida->valor)) }}</td>
                                                <td class="text-end">{{ $formatarAOA($pagoItem) }}</td>
                                                <td class="text-end fw-semibold text-danger">{{ $formatarAOA($saldoItem) }}</td>
                                                <td class="text-center">
                                                    @if ($vencida)
                                                        <span class="badge text-bg-danger">Vencida</span>
                                                    @else
                                                        <span class="badge text-bg-warning">Por pagar</span>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    {{-- ✅ NOVO — Registar + Cancelar nas dívidas --}}
                                                    <div class="d-flex gap-1 justify-content-end">
                                                        <details class="finance-payment-details">
                                                            <summary class="btn btn-sm btn-outline-primary">Registar</summary>
                                                            @include('financeiro.partials.payment-form', ['mensalidade' => $divida, 'saldo' => $saldoItem])
                                                        </details>

                                                        @if ($pagoItem === 0)
                                                            <form method="POST"
                                                                  action="{{ route('financeiro.mensalidades.cancelar', $divida) }}"
                                                                  onsubmit="return confirm('Cancelar esta cobrança de {{ number_format($divida->valor, 2, ',', '.') }} Kz?\n\nEsta acção não pode ser desfeita.');"
                                                                  class="d-inline">
                                                                @csrf
                                                                @method('PATCH')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancelar cobrança">
                                                                    <i class="bi bi-x-lg"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endforeach
                @empty
                    <div class="directory-empty-state p-4">
                        <span><i class="bi bi-check-circle"></i></span>
                        <strong>
                            @if (request('estado_divida') === 'vencidas')
                                Não há cobranças vencidas com estes filtros.
                            @elseif (request('estado_divida') === 'por_vencer')
                                Não há dívidas por vencer com estes filtros.
                            @else
                                Não há cobranças com saldo em dívida para estes filtros.
                            @endif
                        </strong>
                        <p>As cobranças correspondentes aparecerão aqui quando existirem.</p>
                    </div>
                @endforelse
            </div>
            @if($dividasAbertas->hasPages())
                <div class="card-footer">{{ $dividasAbertas->links() }}</div>
            @endif
        </div>
    </section>

    <section id="despesas" class="mb-4">
        <div class="mb-3">
            <h3 class="fs-5 mb-1">3. Despesas da escola</h3>
            <p class="text-muted small mb-0">Registe aqui cada gasto, indicando a categoria, o valor e o meio de pagamento.</p>
        </div>
        <div class="card">
            <div class="card-header"><strong>Registar despesa</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('financeiro.despesas.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="categoria">Categoria</label>
                        <select class="form-select" id="categoria" name="categoria" required>
                            <option value="">Seleciona</option>
                            @foreach ($categoriasDespesa as $chave => $categoria)
                                <option value="{{ $chave }}">{{ $categoria }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="valor_despesa">Valor (Kz)</label>
                        <input class="form-control" id="valor_despesa" type="number" name="valor" min="0.01"
                               step="0.01" max="9999999999" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="descricao">Descrição</label>
                        <input class="form-control" id="descricao" name="descricao" maxlength="255" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="data_despesa">Data da despesa</label>
                        <input class="form-control" id="data_despesa" type="date" name="data_despesa"
                               value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="metodo_despesa">Forma de pagamento</label>
                        <select class="form-select" id="metodo_despesa" name="metodo" required>
                            <option value="">Escolha uma forma</option>
                            @foreach ($metodosPagamento as $metodo)
                                <option value="{{ $metodo }}">{{ $rotulosMetodos[$metodo] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="referencia_despesa">Referência/comprovativo (opcional)</label>
                        <input class="form-control" id="referencia_despesa" name="referencia" maxlength="255">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-plus-circle"></i> Guardar despesa
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section id="movimentos" class="mb-4">
        <h3 class="fs-5 mb-1">4. Histórico de movimentos</h3>
        <p class="text-muted small">Consulte recebimentos, emita recibos e reveja despesas lançadas no período.</p>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>Movimentos recentes</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Data</th><th>Movimento</th><th>Aluno</th><th>Valor</th><th>Acções</th></tr></thead>
                        <tbody>
                            @forelse ($pagamentosRecentes as $pagamento)
                                <tr>
                                    <td>{{ $pagamento->data_pagamento->format('d/m/Y') }}</td>
                                    <td>
                                        @if ($pagamento->isEstorno())
                                            <span class="badge text-bg-danger">Devolução</span>
                                            <div class="small text-muted">Recebimento #{{ $pagamento->estorno_de_id }}</div>
                                        @else
                                            <span class="badge text-bg-success">Recebimento</span>
                                        @endif
                                    </td>
                                    <td>{{ $pagamento->mensalidade->matricula->aluno->nome_completo }}</td>
                                    <td class="{{ $pagamento->isEstorno() ? 'text-danger' : '' }}">
                                        {{ $formatarAOA($financeiro->centimos($pagamento->valor_pago)) }}
                                        @if ($pagamento->isEstorno())
                                            <div class="small">{{ $pagamento->motivo_estorno }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if (! $pagamento->isEstorno())
                                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('financeiro.pagamentos.recibo', $pagamento) }}">Recibo</a>
                                            @php
                                                $valorDisponivelEstorno = max(
                                                    0,
                                                    $financeiro->centimos($pagamento->valor_pago)
                                                        + $financeiro->centimos($pagamento->estornos_sum_valor_pago ?? 0)
                                                );
                                            @endphp
                                            @if ($valorDisponivelEstorno > 0)
                                                <details class="mt-1">
                                                    <summary class="btn btn-sm btn-outline-danger">Registar devolução</summary>
                                                    <form method="POST" action="{{ route('financeiro.pagamentos.estornos.store', $pagamento) }}" class="border rounded p-2 mt-2">
                                                        @csrf
                                                        <label class="form-label small">Valor (máximo {{ $formatarAOA($valorDisponivelEstorno) }})</label>
                                                        <input class="form-control form-control-sm mb-2" type="number" name="valor"
                                                               min="0.01" max="{{ number_format($valorDisponivelEstorno / 100, 2, '.', '') }}"
                                                               step="0.01" required>
                                                        <label class="form-label small">Data da devolução</label>
                                                        <input class="form-control form-control-sm mb-2" type="date" name="data_pagamento"
                                                               value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                                                        <label class="form-label small">Motivo</label>
                                                        <textarea class="form-control form-control-sm mb-2" name="motivo" minlength="5" maxlength="2000" required></textarea>
                                                        <button class="btn btn-sm btn-danger" type="submit">Confirmar devolução</button>
                                                    </form>
                                                </details>
                                            @endif
                                        @else
                                            <span class="small text-muted">Sem recibo</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Sem movimentos neste período.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>Despesas recentes</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Data</th><th>Categoria</th><th>Descrição</th><th>Valor</th></tr></thead>
                        <tbody>
                            @forelse ($despesasRecentes as $despesa)
                                <tr>
                                    <td>{{ $despesa->data_despesa->format('d/m/Y') }}</td>
                                    <td>{{ $categoriasDespesa[$despesa->categoria] ?? $despesa->categoria }}</td>
                                    <td>{{ $despesa->descricao }}</td>
                                    <td>{{ $formatarAOA($financeiro->centimos($despesa->valor)) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">Sem despesas neste período.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    </section>

    {{-- ESTILOS: agrupamento por turma → aluno --}}
    <style>
        .turma-cobranca-header {
            background: linear-gradient(90deg, #eff6ff 0%, #f8fafc 100%);
            border-bottom: 2px solid #bfdbfe;
            border-top: 1px solid #e5e7eb;
            padding: 14px 20px;
        }
        .turma-cobranca-header:first-child { border-top: none; }
        .turma-cobranca-header-danger {
            background: linear-gradient(90deg, #fef2f2 0%, #fafafa 100%);
            border-bottom: 2px solid #fecaca;
        }
        .turma-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #3b82f6;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(59, 130, 246, 0.3);
        }
        .turma-icon-danger {
            background: #ef4444;
            box-shadow: 0 2px 6px rgba(239, 68, 68, 0.3);
        }
        .turma-nome {
            font-weight: 700;
            font-size: 1.05rem;
            color: #0f172a;
            line-height: 1.2;
        }
        .aluno-cobranca-grupo {
            border-bottom: 1px solid #f1f5f9;
            background: #fff;
        }
        .aluno-cobranca-grupo:last-child { border-bottom: none; }
        .aluno-cobranca-summary {
            list-style: none;
            cursor: pointer;
            padding: 12px 20px 12px 28px;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: background 0.15s ease;
        }
        .aluno-cobranca-summary::-webkit-details-marker { display: none; }
        .aluno-cobranca-summary:hover { background: #f8fafc; }
        .aluno-cobranca-grupo[open] > .aluno-cobranca-summary {
            background: #eff6ff;
            border-bottom: 1px solid #dbeafe;
        }
        .aluno-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #3b82f6;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        .aluno-avatar-danger { background: #ef4444; }
        .aluno-nome {
            font-weight: 600;
            color: #0f172a;
            text-decoration: none;
            font-size: 0.95rem;
        }
        .aluno-nome:hover { color: #2563eb; text-decoration: underline; }
        .aluno-cobranca-chevron {
            transition: transform 0.2s ease;
            color: #94a3b8;
            flex-shrink: 0;
        }
        .aluno-cobranca-grupo[open] > .aluno-cobranca-summary .aluno-cobranca-chevron {
            transform: rotate(180deg);
        }
        .aluno-cobranca-detalhes {
            background: #fafbfc;
            padding: 12px 20px 16px 28px;
        }
        .aluno-cobranca-detalhes table {
            background: #fff;
            border-radius: 6px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
        }
    </style>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const turmaSelect = document.getElementById('turma_id');
        const alunoSelect = document.getElementById('matricula_id');
        const matriculas = @json($matriculasAtivas ?? []);

        if (!turmaSelect || !alunoSelect) return;

        turmaSelect.addEventListener('change', function () {
            const turmaId = this.value;
            alunoSelect.innerHTML = '<option value="">Todos os alunos da turma</option>';
            if (!turmaId) return;

            const alunosDaTurma = matriculas.filter(m => m.turma_id == turmaId);
            alunosDaTurma.forEach(m => {
                const option = document.createElement('option');
                option.value = m.id;
                option.textContent = m.aluno.nome_completo + ' (' + m.aluno.numero_matricula + ')';
                alunoSelect.appendChild(option);
            });
        });
    });
    </script>
</x-app-layout>