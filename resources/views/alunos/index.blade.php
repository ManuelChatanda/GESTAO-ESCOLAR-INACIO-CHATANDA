<x-app-layout>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="fs-4 mb-1">Lista de alunos</h1>
            <p class="text-muted mb-0">Pesquise e consulte as fichas dos alunos da escola.</p>
        </div>
        <a href="{{ route('alunos.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Novo aluno
        </a>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('alunos.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="pesquisa">Pesquisar aluno</label>
                    <input class="form-control" id="pesquisa" name="pesquisa" type="search"
                           value="{{ request('pesquisa') }}" placeholder="Nome, matrícula ou BI">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="tipo_aluno">Tipo</label>
                    <select class="form-select" id="tipo_aluno" name="tipo_aluno">
                        <option value="">Todos</option>
                        @foreach (['novo' => 'Novo', 'antigo' => 'Antigo', 'transferido' => 'Transferido', 'concluinte' => 'Concluinte'] as $tipo => $rotulo)
                            <option value="{{ $tipo }}" @selected(request('tipo_aluno') === $tipo)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="turma_id">Turma</label>
                    <select class="form-select" id="turma_id" name="turma_id">
                        <option value="">Todas</option>
                        @foreach ($turmas as $turma)
                            <option value="{{ $turma->id }}" @selected((string) request('turma_id') === (string) $turma->id)>
                                {{ $turma->nome }}{{ $turma->classe ? ' — '.$turma->classe->nome : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="ano_lectivo_id">Ano letivo</label>
                    <select class="form-select" id="ano_lectivo_id" name="ano_lectivo_id">
                        <option value="">Todos</option>
                        @foreach ($anosLectivos as $ano)
                            <option value="{{ $ano->id }}" @selected((string) request('ano_lectivo_id') === (string) $ano->id)>
                                {{ $ano->designacao }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="estado">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">Todos</option>
                        @foreach (['ativo' => 'Ativo', 'transferido' => 'Transferido', 'desistente' => 'Desistente', 'concluido' => 'Concluído'] as $estado => $rotulo)
                            <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-search me-1" aria-hidden="true"></i> Filtrar
                    </button>
                    <a href="{{ route('alunos.index') }}" class="btn btn-outline-secondary">Limpar filtros</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>Alunos</strong>
            <span class="small text-muted">{{ $alunos->total() }} registo(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Matrícula</th>
                        <th>Nome completo</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th class="text-center">Matrículas</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($alunos as $aluno)
                        @php
                            $corEstado = [
                                'ativo' => 'success',
                                'transferido' => 'warning',
                                'desistente' => 'danger',
                                'concluido' => 'secondary',
                            ][$aluno->estado] ?? 'secondary';
                        @endphp
                        <tr>
                            <td>{{ $aluno->numero_matricula }}</td>
                            <td>
                                <a class="fw-semibold text-decoration-none" href="{{ route('alunos.show', $aluno) }}">
                                    {{ $aluno->nome_completo }}
                                </a>
                            </td>
                            <td>{{ $aluno->labelTipoAluno() }}</td>
                            <td><span class="badge text-bg-{{ $corEstado }}">{{ ucfirst($aluno->estado) }}</span></td>
                            <td class="text-center">{{ $aluno->matriculas_count }}</td>
                            <td class="text-end">
                                <a href="{{ route('alunos.show', $aluno) }}" class="btn btn-sm btn-outline-primary" title="Ver ficha">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </a>
                                <a href="{{ route('alunos.edit', $aluno) }}" class="btn btn-sm btn-outline-secondary" title="Editar">
                                    <i class="bi bi-pencil" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Nenhum aluno encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($alunos->hasPages())
            <div class="card-footer">{{ $alunos->links() }}</div>
        @endif
    </div>
</x-app-layout>
