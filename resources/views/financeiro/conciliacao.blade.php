<x-app-layout>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h1 class="fs-4 mb-1">Reconciliação de pagamentos</h1>
            <p class="text-muted mb-0">Compare os movimentos com o extrato externo e registe quem os conferiu.</p>
        </div>
        <a class="btn btn-outline-secondary" href="{{ route('financeiro.index') }}">Voltar ao financeiro</a>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('financeiro.conciliacao') }}" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="data_inicio">Data inicial</label>
                    <input class="form-control" id="data_inicio" type="date" name="data_inicio" value="{{ $filtros['data_inicio'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="data_fim">Data final</label>
                    <input class="form-control" id="data_fim" type="date" name="data_fim" value="{{ $filtros['data_fim'] }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="estado">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="pendentes" @selected(($filtros['estado'] ?? 'pendentes') === 'pendentes')>Por reconciliar</option>
                        <option value="reconciliados" @selected(($filtros['estado'] ?? '') === 'reconciliados')>Reconciliados</option>
                    </select>
                </div>
                <div class="col-md-3"><button class="btn btn-primary w-100">Filtrar</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Movimento</th>
                        <th>Aluno / cobrança</th>
                        <th>Método / referência</th>
                        <th class="text-end">Valor</th>
                        <th>Reconciliação</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimentos as $movimento)
                        <tr>
                            <td>{{ $movimento->data_pagamento->format('d/m/Y') }}</td>
                            <td>
                                @if ($movimento->isEstorno())
                                    <span class="badge text-bg-danger">Devolução</span>
                                    <div class="small text-muted">Origem #{{ $movimento->estorno_de_id }}</div>
                                @else
                                    <span class="badge text-bg-success">Recebimento</span>
                                @endif
                            </td>
                            <td>
                                {{ $movimento->mensalidade?->matricula?->aluno?->nome_completo ?? 'Aluno indisponível' }}
                                <div class="small text-muted">{{ $movimento->mensalidade?->descricao }}</div>
                            </td>
                            <td>
                                {{ ucfirst($movimento->metodo) }}
                                <div class="small text-muted">{{ $movimento->referencia ?: 'Sem referência' }}</div>
                            </td>
                            <td class="text-end {{ $movimento->isEstorno() ? 'text-danger' : '' }}">
                                {{ number_format((float) $movimento->valor_pago, 2, ',', '.') }} Kz
                            </td>
                            <td>
                                @if ($movimento->reconciliado_em)
                                    <span class="badge text-bg-success">Conferido</span>
                                    <div class="small text-muted">
                                        {{ $movimento->reconciliado_em->format('d/m/Y H:i') }}
                                        · {{ $movimento->reconciliadoPor?->name ?? 'Utilizador removido' }}
                                        @if ($movimento->referencia_reconciliacao)
                                            <br>Ref.: {{ $movimento->referencia_reconciliacao }}
                                        @endif
                                    </div>
                                    <details class="mt-1">
                                        <summary class="btn btn-sm btn-outline-warning">Desfazer</summary>
                                        <form method="POST" action="{{ route('financeiro.pagamentos.conciliacao.desfazer', $movimento) }}" class="mt-2">
                                            @csrf
                                            @method('PATCH')
                                            <textarea class="form-control form-control-sm mb-1" name="motivo" minlength="5" maxlength="1000" placeholder="Motivo para desfazer" required></textarea>
                                            <button class="btn btn-sm btn-warning" type="submit">Guardar motivo e desfazer</button>
                                        </form>
                                    </details>
                                @else
                                    <form method="POST" action="{{ route('financeiro.pagamentos.conciliacao', $movimento) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input class="form-control form-control-sm mb-1" name="referencia_reconciliacao" maxlength="255" placeholder="Referência no extrato">
                                        <input class="form-control form-control-sm mb-1" name="observacao_reconciliacao" maxlength="1000" placeholder="Observação (opcional)">
                                        <button class="btn btn-sm btn-outline-success" type="submit">Marcar conferido</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Não há movimentos para estes filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movimentos->hasPages())
            <div class="card-footer">{{ $movimentos->links() }}</div>
        @endif
    </div>
</x-app-layout>
