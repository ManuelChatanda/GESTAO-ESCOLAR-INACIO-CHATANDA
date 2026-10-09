<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Curso: {{ $curso->nome }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('cursos.edit', $curso) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <a href="{{ route('cursos.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Código</p>
                    <p class="fw-bold mb-0">
                        <span class="badge text-bg-secondary">{{ $curso->codigo }}</span>
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Estado</p>
                    <p class="fw-bold mb-0">
                        @if($curso->ativo)
                            <span class="badge text-bg-success">Ativo</span>
                        @else
                            <span class="badge text-bg-secondary">Inativo</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Turmas</p>
                    <p class="fw-bold mb-0">{{ $curso->turmas->count() }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Disciplinas</p>
                    <p class="fw-bold mb-0">{{ $curso->disciplinas->count() }}</p>
                </div>
                @if($curso->descricao)
                    <div class="col-12">
                        <p class="text-muted small mb-0">Descrição</p>
                        <p class="mb-0">{{ $curso->descricao }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Turmas do Curso --}}
    <div class="card mb-3">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-building"></i> Turmas deste Curso</h5>
        </div>
        <div class="card-body">
            @if ($curso->turmas->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Turma</th>
                                <th>Classe</th>
                                <th>Ano Lectivo</th>
                                <th>Alunos</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($curso->turmas as $turma)
                                <tr>
                                    <td>{{ $turma->nome }}</td>
                                    <td>{{ $turma->classe->nome ?? '—' }}</td>
                                    <td>{{ $turma->anoLectivo->designacao ?? '—' }}</td>
                                    <td>{{ $turma->matriculas->where('estado', 'ativa')->count() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted text-center py-3 mb-0">Nenhuma turma criada para este curso.</p>
            @endif
        </div>
    </div>
</x-app-layout>