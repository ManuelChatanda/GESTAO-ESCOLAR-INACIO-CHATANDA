<x-app-layout>
    @php
        $metodos = [
            'dinheiro' => 'Dinheiro',
            'transferencia' => 'Transferência',
            'multicaixa' => 'Multicaixa / TPA',
            'deposito' => 'Depósito',
        ];
        $formatarAOA = fn (int $centimos) => number_format($centimos / 100, 2, ',', '.') . ' Kz';
    @endphp

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h1 class="fs-4 mb-1">Abertura e fecho diário de caixa</h1>
            <p class="text-muted mb-0">Confira os movimentos do operador, conte o dinheiro e registe qualquer diferença.</p>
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
            <form method="GET" action="{{ route('financeiro.fecho-caixa.index') }}" class="row g-3 align-items-end">
                <div class="col-sm-6 col-md-4">
                    <label class="form-label" for="data">Dia de operação</label>
                    <input class="form-control" id="data" type="date" name="data" value="{{ $data }}" max="{{ today()->toDateString() }}" required>
                </div>
                <div class="col-sm-6 col-md-3"><button class="btn btn-outline-primary w-100">Ver totais</button></div>
                <div class="col-sm-6 col-md-3">
                    <a class="btn btn-outline-danger w-100" href="{{ route('financeiro.fecho-caixa.pdf', ['data' => $data]) }}">Descarregar PDF do dia</a>
                </div>
            </form>
        </div>
    </div>

    @if ($abertura)
        <div class="alert alert-info">
            Caixa aberto às {{ $abertura->aberta_em->format('d/m/Y H:i') }}.
            Fundo inicial: <strong>{{ number_format((float) $abertura->dinheiro_inicial, 2, ',', '.') }} Kz</strong>.
            @if ($abertura->observacao)
                <div class="small mt-1">{{ $abertura->observacao }}</div>
            @endif
        </div>
    @elseif ($data === today()->toDateString() && ! $fechoActivo)
        <div class="card mb-4">
            <div class="card-header"><strong>Abertura de caixa</strong></div>
            <div class="card-body">
                <p class="small text-muted">Registe o dinheiro disponível no início do dia. É necessário abrir o caixa antes de receber ou gastar dinheiro físico.</p>
                <form method="POST" action="{{ route('financeiro.fecho-caixa.abrir') }}" class="row g-3">
                    @csrf
                    <input type="hidden" name="data" value="{{ $data }}">
                    <div class="col-md-4">
                        <label class="form-label" for="dinheiro_inicial">Fundo inicial (Kz)</label>
                        <input class="form-control" id="dinheiro_inicial" type="number" name="dinheiro_inicial" min="0" step="0.01" value="{{ old('dinheiro_inicial') }}" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="observacao_abertura">Observação</label>
                        <input class="form-control" id="observacao_abertura" name="observacao" maxlength="1000" value="{{ old('observacao') }}">
                    </div>
                    <div class="col-12"><button class="btn btn-success">Abrir caixa</button></div>
                </form>
            </div>
        </div>
    @elseif ($data === today()->toDateString())
        <div class="alert alert-secondary">Não foi registada uma abertura para este fecho.</div>
    @endif

    <div class="card mb-4">
        <div class="card-header"><strong>Totais do sistema — {{ \Carbon\Carbon::parse($data)->format('d/m/Y') }}</strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Método</th><th class="text-end">Recebimentos</th><th class="text-end">Devoluções</th><th class="text-end">Despesas</th><th class="text-end">Saldo líquido</th></tr></thead>
                <tbody>
                    @foreach ($metodos as $chave => $rotulo)
                        <tr>
                            <td>{{ $rotulo }}</td>
                            <td class="text-end">{{ $formatarAOA($totais['metodos'][$chave]['recebido_centimos']) }}</td>
                            <td class="text-end text-danger">{{ $formatarAOA($totais['metodos'][$chave]['estornado_centimos']) }}</td>
                            <td class="text-end">{{ $formatarAOA($totais['metodos'][$chave]['despesas_centimos']) }}</td>
                            <td class="text-end fw-semibold">{{ $formatarAOA($totais['metodos'][$chave]['liquido_centimos']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body border-top">
            <p class="mb-1">Fundo inicial: <strong>{{ $formatarAOA($totais['dinheiro_inicial_centimos']) }}</strong></p>
            <p class="mb-1">Dinheiro esperado na caixa: <strong>{{ $formatarAOA($totais['dinheiro_esperado_centimos']) }}</strong></p>
            <p class="small text-muted mb-0">O esperado corresponde ao fundo inicial mais recebimentos em dinheiro, menos devoluções e despesas em dinheiro deste operador e desta data.</p>
        </div>
    </div>

    @if ($fechoActivo)
        <div class="alert alert-warning">
            <strong>Caixa fechado.</strong>
            Contado: {{ number_format((float) $fechoActivo->dinheiro_contado, 2, ',', '.') }} Kz ·
            Diferença: {{ number_format((float) $fechoActivo->diferenca, 2, ',', '.') }} Kz ·
            Fechado em {{ $fechoActivo->fechado_em->format('d/m/Y H:i') }}.
        </div>
    @else
        <div class="card mb-4">
            <div class="card-header"><strong>Registar fecho</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('financeiro.fecho-caixa.store') }}" class="row g-3">
                    @csrf
                    <input type="hidden" name="data" value="{{ $data }}">
                    <div class="col-md-4">
                        <label class="form-label" for="dinheiro_contado">Dinheiro contado (Kz)</label>
                        <input class="form-control" id="dinheiro_contado" type="number" name="dinheiro_contado" min="0" step="0.01" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="observacao">Observação / explicação da diferença</label>
                        <input class="form-control" id="observacao" name="observacao" maxlength="2000">
                    </div>
                    <div class="col-12"><button class="btn btn-primary">Confirmar fecho</button></div>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header"><strong>Histórico dos fechos do dia</strong></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Operador</th><th>Versão</th><th>Fecho</th><th>Totais por método</th><th>Esperado</th><th>Contado</th><th>Diferença</th><th>Estado / ação</th></tr></thead>
                <tbody>
                    @forelse ($fechos as $fecho)
                        <tr>
                            <td>{{ $fecho->utilizador?->name ?? 'Utilizador removido' }}</td>
                            <td>{{ $fecho->sequencia }}</td>
                            <td>{{ $fecho->fechado_em->format('d/m/Y H:i') }}</td>
                            <td>
                                <details>
                                    <summary class="btn btn-sm btn-outline-secondary">Ver totais</summary>
                                    <div class="small mt-2">
                                        @foreach ($fecho->totais_sistema as $metodo => $valores)
                                            <div class="border-bottom py-1">
                                                <strong>{{ $metodos[$metodo] ?? ucfirst($metodo) }}</strong>:
                                                recebido {{ $formatarAOA($valores['recebido_centimos']) }},
                                                devolvido {{ $formatarAOA($valores['estornado_centimos']) }},
                                                despesas {{ $formatarAOA($valores['despesas_centimos']) }}
                                            </div>
                                        @endforeach
                                        <div class="border-bottom py-1">
                                            <strong>Fundo inicial</strong>: {{ number_format((float) $fecho->dinheiro_inicial, 2, ',', '.') }} Kz
                                        </div>
                                    </div>
                                </details>
                            </td>
                            <td>{{ number_format((float) $fecho->dinheiro_esperado, 2, ',', '.') }} Kz</td>
                            <td>{{ number_format((float) $fecho->dinheiro_contado, 2, ',', '.') }} Kz</td>
                            <td>{{ number_format((float) $fecho->diferenca, 2, ',', '.') }} Kz</td>
                            <td>
                                @if ($fecho->reaberto_em)
                                    <span class="badge text-bg-warning">Reaberto</span>
                                    <div class="small text-muted">{{ $fecho->motivo_reabertura }}</div>
                                @else
                                    <span class="badge text-bg-success">Fechado</span>
                                    @if (auth()->user()->isAdmin())
                                        <details class="mt-1">
                                            <summary class="btn btn-sm btn-outline-warning">Reabrir</summary>
                                            <form method="POST" action="{{ route('financeiro.fecho-caixa.reabrir', $fecho) }}" class="mt-2">
                                                @csrf
                                                @method('PATCH')
                                                <textarea class="form-control form-control-sm mb-1" name="motivo_reabertura" minlength="5" maxlength="1000" placeholder="Motivo obrigatório" required></textarea>
                                                <button class="btn btn-sm btn-warning">Confirmar reabertura</button>
                                            </form>
                                        </details>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-3">Ainda não há fechos para este dia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
