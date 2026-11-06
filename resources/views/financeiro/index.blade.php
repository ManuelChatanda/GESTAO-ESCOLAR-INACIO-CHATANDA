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
            </nav>
        </div>
    </div>

    @if ($quantidadeAtrasadas > 0)
        <div class="alert alert-warning" role="alert">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i> Existem cobranças vencidas.</strong>
            Consulte a secção <a href="#dividas" class="alert-link">Dívidas</a> para ver os alunos e saldos.
        </div>
    @endif

    <section id="cobrancas" class="mb-4">
        <div class="mb-3">
            <h3 class="fs-5 mb-1">1. Cobranças e recebimentos</h3>
            <p class="text-muted small mb-0">
                Primeiro emita as mensalidades. Para receber, localize o aluno na tabela e escolha
                <strong>Registar recebimento</strong>. Pode lançar o pagamento total ou parcial.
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
                        {{-- Preenchido via JavaScript --}}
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

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <strong>Mensalidades de {{ $meses[$mes] }} {{ $ano }}</strong>
            <span class="small text-muted">
                {{ $mensalidades->total() }} cobrança(s)
                <span class="d-none d-md-inline">· deslize a tabela para ver todas as colunas.</span>
            </span>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0 finance-data-table">
                <thead>
                    <tr>
                        <th>Aluno</th><th>Turma</th><th>Referência</th><th>Vencimento</th><th>Valor</th>
                        <th>Pago</th><th>Saldo</th><th>Estado</th><th>Acção</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mensalidades as $mensalidade)
                        @php
                            $saldo = $mensalidade->saldo_centimos;
                            $pago = $financeiro->centimos($mensalidade->pagamentos_sum_valor_pago ?? 0);
                            $estado = $mensalidade->estado === 'isento' ? 'isento' : ($saldo === 0 ? 'pago' :
                                ($mensalidade->data_vencimento->lt(today()) ? 'atrasado' : 'pendente'));
                        @endphp
                        <tr>
                            <td>
                                <a class="finance-student-link" href="{{ route('financeiro.alunos.extrato', $mensalidade->matricula->aluno) }}">
                                    {{ $mensalidade->matricula->aluno->nome_completo }}
                                </a>
                                <div class="small text-muted">{{ $mensalidade->matricula->aluno->numero_matricula }}</div>
                            </td>
                            <td>{{ $mensalidade->matricula->turma->nome ?? '—' }}</td>
                            <td>
                                {{ $mensalidade->descricao ?? ($meses[$mensalidade->mes] ?? $mensalidade->mes) . ' ' . $mensalidade->ano }}
                            </td>
                            <td>{{ $mensalidade->data_vencimento->format('d/m/Y') }}</td>
                            <td>{{ $formatarAOA($financeiro->centimos($mensalidade->valor)) }}</td>
                            <td>{{ $formatarAOA($pago) }}</td>
                            <td class="fw-semibold">{{ $formatarAOA($saldo) }}</td>
                            <td>
                                @if ($estado === 'pago')
                                    <span class="badge text-bg-success">Pago</span>
                                @elseif ($estado === 'isento')
                                    <span class="badge text-bg-secondary">Isento</span>
                                @elseif ($estado === 'atrasado')
                                    <span class="badge text-bg-danger">Atrasado</span>
                                @else
                                    <span class="badge text-bg-warning">Pendente</span>
                                @endif
                            </td>
                            <td>
                                @if ($saldo > 0 && $estado !== 'isento')
                                    <details class="finance-payment-details">
                                        <summary class="btn btn-sm btn-outline-primary">Registar recebimento</summary>
                                        @include('financeiro.partials.payment-form', ['mensalidade' => $mensalidade, 'saldo' => $saldo])
                                    </details>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="directory-empty-state">
                                    <span><i class="bi bi-search"></i></span>
                                    <strong>Nenhuma cobrança encontrada para {{ $meses[$mes] }} {{ $ano }}.</strong>
                                    <p>Experimente alterar o aluno, a turma, o mês ou o tipo de cobrança.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $mensalidades->links() }}</div>
    </div>
    </section>

    <section id="dividas" class="mb-4">
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>2. Dívidas — todos os períodos</strong>
            <span class="badge text-bg-danger">{{ $quantidadeEmAberto }} cobrança(s)</span>
        </div>
        <div class="table-responsive">
            <p class="table-scroll-hint mb-0"><i class="bi bi-arrow-left-right"></i> Em ecrãs pequenos, deslize para consultar todas as colunas.</p>
            <table class="table table-striped table-hover align-middle mb-0 finance-data-table">
                <thead>
                    <tr>
                        <th>Aluno</th><th>Turma</th><th>Referência</th><th>Vencimento</th>
                        <th>Valor cobrado</th><th>Total pago</th><th>Saldo em dívida</th><th>Estado</th><th>Acções</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($dividasAbertas as $divida)
                        @php
                            $saldoDivida = $divida->saldo_centimos;
                            $pagoDivida = $financeiro->centimos($divida->pagamentos_sum_valor_pago ?? 0);
                            $vencida = $divida->data_vencimento->lt(today());
                        @endphp
                        <tr>
                            <td>
                                <a class="finance-student-link" href="{{ route('financeiro.alunos.extrato', $divida->matricula->aluno) }}">
                                    {{ $divida->matricula->aluno->nome_completo }}
                                </a>
                                <div class="small text-muted">{{ $divida->matricula->aluno->numero_matricula }}</div>
                            </td>
                            <td>{{ $divida->matricula->turma->nome ?? '—' }}</td>
                            <td>
                                {{ $divida->descricao ?? ($meses[$divida->mes] ?? $divida->mes) . ' ' . $divida->ano }}
                            </td>
                            <td>{{ $divida->data_vencimento->format('d/m/Y') }}</td>
                            <td>{{ $formatarAOA($financeiro->centimos($divida->valor)) }}</td>
                            <td>{{ $formatarAOA($pagoDivida) }}</td>
                            <td class="fw-semibold text-danger">{{ $formatarAOA($saldoDivida) }}</td>
                            <td>
                                @if ($vencida)
                                    <span class="badge text-bg-danger">Vencida</span>
                                @else
                                    <span class="badge text-bg-warning">Por pagar</span>
                                @endif
                            </td>
                            <td>
                                <details class="finance-payment-details">
                                    <summary class="btn btn-sm btn-outline-primary">Registar pagamento</summary>
                                    @include('financeiro.partials.payment-form', ['mensalidade' => $divida, 'saldo' => $saldoDivida])
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="directory-empty-state">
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
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $dividasAbertas->links() }}</div>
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
                <div class="card-header"><strong>Recebimentos recentes</strong></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Data</th><th>Aluno</th><th>Valor</th><th>Recibo</th></tr></thead>
                        <tbody>
                            @forelse ($pagamentosRecentes as $pagamento)
                                <tr>
                                    <td>{{ $pagamento->data_pagamento->format('d/m/Y') }}</td>
                                    <td>{{ $pagamento->mensalidade->matricula->aluno->nome_completo }}</td>
                                    <td>{{ $formatarAOA($financeiro->centimos($pagamento->valor_pago)) }}</td>
                                    <td><a class="btn btn-sm btn-outline-secondary" href="{{ route('financeiro.pagamentos.recibo', $pagamento) }}">PDF</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted">Sem recebimentos neste período.</td></tr>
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

    {{-- SCRIPT PARA CARREGAR OS ALUNOS DA TURMA --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const turmaSelect = document.getElementById('turma_id');
        const alunoSelect = document.getElementById('matricula_id');
        const matriculas = @json($matriculasAtivas ?? []);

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