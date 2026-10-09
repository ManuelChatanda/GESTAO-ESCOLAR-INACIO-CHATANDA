<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Disciplina: {{ $disciplina->nome }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('disciplinas.edit', $disciplina) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <a href="{{ route('disciplinas.index') }}" class="btn btn-secondary">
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
                        <span class="badge text-bg-secondary">{{ $disciplina->codigo }}</span>
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Classe</p>
                    <p class="fw-bold mb-0">{{ $disciplina->classe->nome ?? '—' }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Curso</p>
                    <p class="fw-bold mb-0">
                        @if($disciplina->curso)
                            <span class="badge text-bg-info">{{ $disciplina->curso->nome }}</span>
                        @else
                            <span class="badge text-bg-light text-dark">Comum</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Turmas</p>
                    <p class="fw-bold mb-0">{{ $disciplina->turmas->count() }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Turmas que usam esta disciplina --}}
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-building"></i> Turmas que usam esta disciplina</h5>
        </div>
        <div class="card-body">
            @if ($disciplina->turmas->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Turma</th>
                                <th>Classe</th>
                                <th>Ano Lectivo</th>
                                <th>Professor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($disciplina->turmas as $turma)
                                <tr>
                                    <td>{{ $turma->nome }}</td>
                                    <td>{{ $turma->classe->nome ?? '—' }}</td>
                                    <td>{{ $turma->anoLectivo->designacao ?? '—' }}</td>
                                    <td>{{ $turma->pivot->user_id ? \App\Models\User::find($turma->pivot->user_id)?->name : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted text-center py-3 mb-0">Esta disciplina ainda não está associada a nenhuma turma.</p>
            @endif
        </div>
    </div>
</x-app-layout>