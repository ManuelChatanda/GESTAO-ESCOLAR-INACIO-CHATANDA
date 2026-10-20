<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">
                <i class="bi bi-file-earmark-text"></i> Matrícula #{{ $matricula->id }}
            </h2>
            <p class="text-muted mb-0">
                {{ $matricula->aluno->nome_completo }} — {{ $matricula->turma->nome }}
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.show', $matricula->aluno_id) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar ao Aluno
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success" role="status">{{ session('sucesso') }}</div>
    @endif

    {{-- Dados do aluno --}}
    <div class="card mb-3">
        <div class="card-header">
            <strong>👤 Aluno</strong>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6"><strong>Nome:</strong> {{ $matricula->aluno->nome_completo }}</div>
                <div class="col-md-6"><strong>Nº Matrícula:</strong> {{ $matricula->aluno->numero_matricula }}</div>
                <div class="col-md-6"><strong>Tipo:</strong> {{ $matricula->aluno->labelTipoAluno() }}</div>
                <div class="col-md-6"><strong>Turma:</strong> {{ $matricula->turma->nome }} ({{ $matricula->turma->classe->nome ?? '' }})</div>
                <div class="col-md-6"><strong>Ano Letivo:</strong> {{ $matricula->anoLectivo->designacao }}</div>
                <div class="col-md-6"><strong>Data Matrícula:</strong> {{ $matricula->data_matricula->format('d/m/Y') }}</div>
            </div>
        </div>
    </div>

    {{-- Resumo financeiro --}}
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <div class="small">Total Cobrado</div>
                    <h4 class="mb-0">{{ number_format($total, 2, ',', '.') }} Kz</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <div class="small">Total Pago</div>
                    <h4 class="mb-0">{{ number_format($pago, 2, ',', '.') }} Kz</h4>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-danger">
                <div class="card-body">
                    <div class="small">Saldo em Dívida</div>
                    <h4 class="mb-0">{{ number_format($saldo, 2, ',', '.') }} Kz</h4>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabela de taxas emitidas --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>💰 Taxas Emitidas</strong>
            <a href="{{ route('financeiro.index', ['mes' => $matricula->mes_adiantado ?? now()->month, 'ano' => $matricula->ano_adiantado ?? now()->year]) }}"
               class="btn btn-sm btn-outline-primary">
                <i class="bi bi-cash-coin"></i> Ir ao Financeiro
            </a>
        </div>
        <div class="card-body">
            @if ($matricula->mensalidades->isEmpty())
                <p class="text-muted mb-0">Nenhuma taxa emitida.</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Tipo</th>
                                <th>Descrição</th>
                                <th>Vencimento</th>
                                <th class="text-end">Valor</th>
                                <th class="text-end">Pago</th>
                                <th class="text-end">Saldo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matricula->mensalidades as $mensalidade)
                                <tr>
                                    <td>{{ $mensalidade->labelTipo() }}</td>
                                    <td>
                                        {{ $mensalidade->descricao ?? '—' }}
                                        @if ($mensalidade->is_adiantamento)
                                            <span class="badge bg-warning text-dark ms-1">ADIANTAMENTO</span>
                                        @endif
                                    </td>
                                    <td>{{ $mensalidade->data_vencimento->format('d/m/Y') }}</td>
                                    <td class="text-end">{{ number_format($mensalidade->valor, 2, ',', '.') }}</td>
                                    <td class="text-end text-success">{{ number_format($mensalidade->total_pago, 2, ',', '.') }}</td>
                                    <td class="text-end text-danger">{{ number_format($mensalidade->saldo, 2, ',', '.') }}</td>
                                    <td>{{ $mensalidade->labelEstado() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="3" class="text-end">TOTAL:</td>
                                <td class="text-end">{{ number_format($total, 2, ',', '.') }}</td>
                                <td class="text-end text-success">{{ number_format($pago, 2, ',', '.') }}</td>
                                <td class="text-end text-danger">{{ number_format($saldo, 2, ',', '.') }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="alert alert-info mb-0 mt-3">
                    <i class="bi bi-info-circle"></i>
                    Para registar pagamentos, use o módulo <strong>Financeiro</strong>.
                </div>
            @endif
        </div>
    </div>

    {{-- Ações --}}
    <div class="mt-3 d-flex gap-2">
        <a href="{{ route('financeiro.alunos.extrato', $matricula->aluno_id) }}" class="btn btn-primary">
            <i class="bi bi-graph-up"></i> Ver Extrato Completo
        </a>
        <a href="{{ route('alunos.show', $matricula->aluno_id) }}" class="btn btn-secondary">
            <i class="bi bi-person"></i> Ficha do Aluno
        </a>
    </div>
</x-app-layout>