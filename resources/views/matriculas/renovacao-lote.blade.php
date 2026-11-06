<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">🔄 Renovação em Lote</h2>
            <p class="text-muted mb-0">Ano Letivo Ativo: {{ $anoActivo->designacao }}</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif

    @if (session('info'))
        <div class="alert alert-info">{{ session('info') }}</div>
    @endif

    <div class="card mb-3">
        <div class="card-header"><strong>1. Escolher Turma de Origem</strong></div>
        <div class="card-body">
            <form method="GET" action="{{ route('matriculas.renovacao-lote') }}">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Turma de Origem (ano anterior)</label>
                        <select name="turma_origem_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($turmasOrigem as $t)
                                <option value="{{ $t->id }}" @selected(request('turma_origem_id') == $t->id)>
                                    {{ $t->nome }} — {{ $t->classe->nome }} — {{ $t->anoLectivo->designacao }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Carregar Alunos
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if ($alunos->isNotEmpty())
        <div class="card">
            <div class="card-header">
                <strong>2. Confirmar Renovação</strong>
                <span class="text-muted">— {{ $alunos->count() }} aluno(s)</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('matriculas.renovacao-lote.store') }}">
                    @csrf

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label class="form-label">Turma de Destino *</label>
                            <select name="turma_destino_id" class="form-select" required>
                                <option value="">-- Selecione --</option>
                                @foreach ($turmasDestino as $t)
                                    <option value="{{ $t->id }}">
                                        {{ $t->nome }} — {{ $t->classe->nome }} — {{ $t->anoLectivo->designacao }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Data *</label>
                            <input type="date" name="data_matricula" value="{{ now()->toDateString() }}" class="form-control" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Mês 1ª Mens. *</label>
                            <select name="mes_adiantado" class="form-select" required>
                                @for ($m = 1; $m <= 12; $m++)
                                    <option value="{{ $m }}" @selected($m == now()->month)>
                                        {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                    </option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Ano *</label>
                            <input type="number" name="ano_adiantado" value="{{ now()->year }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 40px;"><input type="checkbox" id="selectAll" checked></th>
                                    <th>Aluno</th>
                                    <th>Nº Matrícula</th>
                                    <th>Decisão Anual</th>
                                    <th>Classe Destino</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($alunos as $item)
                                    @php
                                        $aluno = $item['aluno'];
                                        $decisao = $item['decisao'];
                                        $resultado = $decisao['resultado'] ?? 'pendente';
                                        $podeRenovar = in_array($resultado, ['transita', 'repete'], true);
                                    @endphp
                                    <tr class="{{ !$podeRenovar ? 'table-warning' : '' }}">
                                        <td>
                                            <input type="checkbox" name="alunos[]" value="{{ $aluno->id }}"
                                                   {{ $podeRenovar ? 'checked' : 'disabled' }}>
                                        </td>
                                        <td>{{ $aluno->nome_completo }}</td>
                                        <td>{{ $aluno->numero_matricula }}</td>
                                        <td>
                                            @if (!$decisao)
                                                <span class="badge bg-secondary">Sem decisão</span>
                                            @elseif ($resultado === 'transita')
                                                <span class="badge bg-success">Transita</span>
                                            @elseif ($resultado === 'repete')
                                                <span class="badge bg-warning text-dark">Repete</span>
                                            @elseif ($resultado === 'conclui')
                                                <span class="badge bg-info">Conclui</span>
                                            @else
                                                <span class="badge bg-secondary">Pendente</span>
                                                @if (!empty($decisao['motivo']))
                                                    <div class="small text-muted">{{ $decisao['motivo'] }}</div>
                                                @endif
                                            @endif
                                        </td>
                                        <td>{{ $decisao['classe_destino'] ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="bi bi-check-lg"></i> Renovar Selecionados
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        document.getElementById('selectAll')?.addEventListener('change', function() {
            document.querySelectorAll('input[name="alunos[]"]:not(:disabled)').forEach(cb => {
                cb.checked = this.checked;
            });
        });
    </script>
</x-app-layout>