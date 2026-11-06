<x-app-layout>
    @php($formatarAOA = fn (int $centimos) => number_format($centimos / 100, 2, ',', '.') . ' Kz')
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h2 class="fs-4 mb-1">Relatórios financeiros</h2>
            <p class="text-muted mb-0">Analise cobranças, recebimentos, dívidas e despesas por período.</p>
        </div>
        <a class="btn btn-outline-success" href="{{ route('financeiro.relatorios.csv', request()->query()) }}">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar CSV
        </a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('financeiro.relatorios') }}" class="row g-3 align-items-end">
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="data_inicio">Data inicial</label>
                    <input class="form-control" type="date" id="data_inicio" name="data_inicio" value="{{ $filtros['data_inicio'] }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="data_fim">Data final</label>
                    <input class="form-control" type="date" id="data_fim" name="data_fim" value="{{ $filtros['data_fim'] }}">
                </div>
                <div class="col-lg-3 col-md-4">
                    <label class="form-label" for="ano_lectivo_id">Ano lectivo</label>
                    <select class="form-select" id="ano_lectivo_id" name="ano_lectivo_id">
                        <option value="">Todos</option>
                        @foreach ($anosLectivos as $ano)
                            <option value="{{ $ano->id }}" @selected(($filtros['ano_lectivo_id'] ?? '') == $ano->id)>{{ $ano->designacao }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label" for="turma_id">Turma</label>
                    <select class="form-select" id="turma_id" name="turma_id">
                        <option value="">Todas</option>
                        @foreach ($turmas as $turma)
                            <option value="{{ $turma->id }}" @selected(($filtros['turma_id'] ?? '') == $turma->id)>{{ $turma->nome }} — {{ $turma->classe->nome ?? '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-6">
                    <label class="form-label" for="tipo">Cobrança</label>
                    <select class="form-select" id="tipo" name="tipo">
                        <option value="">Todos os tipos</option>
                        <option value="propina" @selected(($filtros['tipo'] ?? '') === 'propina')>Propinas</option>
                        <option value="taxa" @selected(($filtros['tipo'] ?? '') === 'taxa')>Taxas</option>
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Aplicar filtros</button></div>
            </form>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
    @endif

    <div class="row g-3 mb-4">
        @foreach ([
            ['Cobrado', $totalCobradoCentimos, 'primary'],
            ['Recebido no período', $totalRecebidoCentimos, 'success'],
            ['Despesas no período', $totalDespesasCentimos, 'danger'],
            ['Saldo em aberto', $saldoEmAbertoCentimos, 'warning'],
        ] as [$titulo, $valor, $cor])
            <div class="col-6 col-xl-3">
                <div class="card h-100 border-start border-4 border-{{ $cor }}"><div class="card-body">
                    <div class="small text-muted">{{ $titulo }}</div><div class="fs-5 fw-semibold">{{ $formatarAOA($valor) }}</div>
                </div></div>
            </div>
        @endforeach
    </div>
    <p class="small text-muted">Período analisado: {{ \Carbon\Carbon::parse($filtros['data_inicio'])->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($filtros['data_fim'])->format('d/m/Y') }}. O saldo em aberto considera as cobranças com vencimento neste período, descontando todos os pagamentos já registados.</p>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>Despesas por categoria</strong></div>
                <div class="table-responsive"><table class="table table-sm mb-0">
                    <thead><tr><th>Categoria</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @php($categorias = ['salarios' => 'Salários e honorários', 'agua_luz' => 'Água e energia', 'material_escolar' => 'Material escolar', 'manutencao' => 'Manutenção e reparações', 'alimentacao' => 'Alimentação', 'transporte' => 'Transporte', 'servicos' => 'Serviços e comunicações', 'impostos' => 'Impostos e taxas', 'outros' => 'Outras despesas'])
                        @forelse ($despesasPorCategoria as $categoria => $itens)
                            <tr><td>{{ $categorias[$categoria] ?? $categoria }}</td><td class="text-end">{{ $formatarAOA($itens->sum(fn ($item) => $financeiro->centimos($item->valor))) }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted">Sem despesas neste período.</td></tr>
                        @endforelse
                    </tbody>
                </table></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header"><strong>Resumo das cobranças</strong></div>
                <div class="card-body">
                    <p class="mb-1">Cobranças no período: <strong>{{ $mensalidades->count() }}</strong></p>
                    <p class="mb-1">Recebimentos registados: <strong>{{ $pagamentos->count() }}</strong></p>
                    <p class="mb-0">Despesas registadas: <strong>{{ $despesas->count() }}</strong></p>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
