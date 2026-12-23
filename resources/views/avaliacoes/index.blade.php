<x-app-layout>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h2 class="fs-4 mb-1">Avaliações Contínuas</h2>
            <p class="text-muted mb-0">Registe aqui as fichas, trabalhos e participações. O MAC é calculado automaticamente através da média simples das notas.</p>
        </div>
        
        {{-- ✅ Botão para voltar às notas mantendo os filtros --}}
        @if(request('turma_id') && request('disciplina_id') && request('periodo'))
            <a href="{{ route('notas.index', ['turma_id' => request('turma_id'), 'disciplina_id' => request('disciplina_id'), 'periodo' => request('periodo')]) }}" 
               class="btn btn-outline-secondary mt-1">
                <i class="bi bi-arrow-left me-1"></i> Voltar às Notas
            </a>
        @else
            <a href="{{ route('notas.index') }}" class="btn btn-outline-secondary mt-1">
                <i class="bi bi-arrow-left me-1"></i> Ir para Notas
            </a>
        @endif
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('avaliacoes.index') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Turma</label>
                    <select name="turma_id" class="form-select" required>
                        <option value="">Seleciona</option>
                        @foreach ($turmas as $t)
                            <option value="{{ $t->id }}" @selected(request('turma_id') == $t->id)>
                                {{ $t->nome }} — {{ $t->classe->nome ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Disciplina</label>
                    <select name="disciplina_id" class="form-select" required>
                        <option value="">Seleciona</option>
                        @foreach ($disciplinas as $d)
                            <option value="{{ $d->id }}" @selected(request('disciplina_id') == $d->id)>{{ $d->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Período</label>
                    <select name="periodo" class="form-select" required>
                        <option value="">Seleciona</option>
                        <option value="1_trimestre" @selected(request('periodo') === '1_trimestre')>1.º Trimestre</option>
                        <option value="2_trimestre" @selected(request('periodo') === '2_trimestre')>2.º Trimestre</option>
                        <option value="3_trimestre" @selected(request('periodo') === '3_trimestre')>3.º Trimestre</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary w-100">Abrir</button>
                </div>
            </form>
        </div>
    </div>

    @if ($turmaSelecionada && $matriculas->isNotEmpty())
        @if ($pautaBloqueada)
            <div class="alert alert-warning">Esta pauta está fechada. Peça à Direcção para reabrir antes de adicionar avaliações.</div>
        @endif

        <div class="card">
            <div class="card-header">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <strong>{{ $turmaSelecionada->nome }} · {{ $disciplinas->firstWhere('id', request('disciplina_id'))?->nome }} · {{ ucfirst(str_replace('_',' ',request('periodo'))) }}</strong>
                    @if (request()->filled('matricula_id'))
                        <a href="{{ route('avaliacoes.index', request()->only(['turma_id', 'disciplina_id', 'periodo'])) }}"
                           class="btn btn-sm btn-outline-secondary">Ver todos os alunos</a>
                    @endif
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 22%;">Aluno</th>
                                <th>Avaliações registadas</th>
                                <th style="width: 8%;" class="text-center">MAC</th>
                                <th style="width: 12%;" class="text-center">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matriculas as $matricula)
                                @php
                                    $avs = $avaliacoesPorMatricula->get($matricula->id, collect());
                                    $mac = $macPorMatricula->get($matricula->id);
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $matricula->aluno->nome_completo }}</strong>
                                        <div class="small text-muted">{{ $matricula->aluno->numero_matricula }}</div>
                                    </td>
                                    <td>
                                        @if ($avs->isEmpty())
                                            <em class="text-muted small">Sem avaliações lançadas</em>
                                        @else
                                            <ul class="list-unstyled mb-1 small">
                                                @foreach ($avs as $a)
                                                    <li class="d-flex justify-content-between align-items-center border-bottom py-1">
                                                        <span>
                                                            <span class="badge text-bg-light border">{{ $a->labelTipo() }}</span>
                                                            <strong>{{ $a->descricao }}</strong>
                                                            <span class="text-muted">· {{ $a->data_avaliacao->format('d/m') }}</span>
                                                        </span>
                                                        <span class="d-flex align-items-center gap-2">
                                                            <strong class="{{ (float)$a->nota < ($criterios['aprovacao'] ?? 10) ? 'text-danger' : 'text-success' }}">{{ number_format((float)$a->nota, 1, ',', '.') }}</strong>
                                                            @if (!$pautaBloqueada && !$a->bloqueado)
                                                                <form method="POST" action="{{ route('avaliacoes.destroy', $a) }}" onsubmit="return confirm('Apagar esta avaliação?');">
                                                                    @csrf @method('DELETE')
                                                                    <button class="btn btn-sm btn-outline-danger" type="submit" title="Apagar">×</button>
                                                                </form>
                                                            @endif
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                            <small class="text-muted">Média de {{ $avs->count() }} avaliação(ões)</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($mac !== null)
                                            <span class="badge {{ $mac < 10 ? 'text-bg-danger' : 'text-bg-success' }} fs-6">{{ $mac }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if (!$pautaBloqueada)
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modal-{{ $matricula->id }}">
                                                + Avaliação
                                            </button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================================ --}}
    {{-- MODAIS (fora da tabela para funcionar corretamente) --}}
    {{-- ============================================================ --}}
    @if ($turmaSelecionada && $matriculas->isNotEmpty() && !$pautaBloqueada)
        @foreach ($matriculas as $matricula)
            <div class="modal fade" id="modal-{{ $matricula->id }}" tabindex="-1" aria-labelledby="modalLabel-{{ $matricula->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form method="POST" action="{{ route('avaliacoes.store') }}" class="modal-content">
                        @csrf
                        <input type="hidden" name="matricula_id" value="{{ $matricula->id }}">
                        <input type="hidden" name="disciplina_id" value="{{ request('disciplina_id') }}">
                        <input type="hidden" name="periodo" value="{{ request('periodo') }}">
                        
                        <div class="modal-header bg-light">
                            <h5 class="modal-title" id="modalLabel-{{ $matricula->id }}">
                                Nova avaliação — {{ $matricula->aluno->nome_completo }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                        </div>
                        
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Descrição</label>
                                <input type="text" name="descricao" class="form-control" placeholder="Ex: Ficha nº 3" required maxlength="150">
                            </div>
                            <div class="row g-3">
                                <div class="col-7">
                                    <label class="form-label fw-bold">Tipo</label>
                                    <select name="tipo" class="form-select" required>
                                        <option value="ficha">📝 Ficha</option>
                                        <option value="trabalho_casa">🏠 Trabalho de casa</option>
                                        <option value="trabalho_grupo">👥 Trabalho de grupo</option>
                                        <option value="participacao">🙋 Participação</option>
                                        <option value="oral">🎤 Oral</option>
                                        <option value="pratico">🔬 Prático</option>
                                        <option value="outro">📌 Outro</option>
                                    </select>
                                </div>
                                <div class="col-5">
                                    <label class="form-label fw-bold">Data</label>
                                    <input type="date" name="data_avaliacao" class="form-control" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required>
                                </div>
                            </div>
                            
                            <div class="row g-3 mt-1">
                                <div class="col-12">
                                    <label class="form-label fw-bold">Nota (0–20)</label>
                                    <input type="number" name="nota" class="form-control form-control-lg text-center" min="{{ $criterios['minimo'] ?? 0 }}" max="{{ $criterios['maximo'] ?? 20 }}" step="0.01" required placeholder="0.00">
                                </div>
                            </div>

                            <div class="mt-3">
                                <label class="form-label fw-bold">Observação (opcional)</label>
                                <textarea name="observacao" class="form-control" rows="2" maxlength="500"></textarea>
                            </div>
                        </div>
                        
                        <div class="modal-footer bg-light">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2-circle me-1"></i> Guardar avaliação
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    @endif
</x-app-layout>