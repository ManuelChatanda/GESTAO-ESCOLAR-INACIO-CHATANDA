<x-app-layout>
    @php($podeMatricular = in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria'], true))
    <div class="mb-3">
        <div class="mb-3">
            <h2 class="fs-4 mb-0">Turma: {{ $turma->nome }}</h2>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('turmas.alunos.lista', $turma) }}" class="btn btn-outline-dark">
                <i class="bi bi-printer"></i> Lista de Alunos
            </a>
            @if (in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                <a href="{{ route('matriculas.create') }}?turma_id={{ $turma->id }}" class="btn btn-primary">
                    <i class="bi bi-person-plus-fill"></i> Matricular Aluno
                </a>
            @endif
            @if (in_array(Auth::user()->perfil, ['admin', 'direcao']))
                <a href="{{ route('turmas.disciplinas', $turma) }}" class="btn btn-info">
                    <i class="bi bi-book-fill"></i> Gerir Disciplinas
                </a>
                <a href="{{ route('turmas.edit', $turma) }}" class="btn btn-warning">
                    <i class="bi bi-pencil"></i> Editar
                </a>
            @endif
            <a href="{{ route('turmas.index') }}" class="btn btn-secondary">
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

    {{-- Info da Turma --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Classe</p>
                    <p class="fw-bold mb-0">{{ $turma->classe->nome ?? '—' }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Curso</p>
                    <p class="fw-bold mb-0">
                        @if($turma->curso)
                            <span class="badge text-bg-primary">
                                <i class="bi bi-mortarboard-fill"></i> {{ $turma->curso->nome }}
                            </span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Ano Lectivo</p>
                    <p class="fw-bold mb-0">{{ $turma->anoLectivo->designacao ?? '—' }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Sala</p>
                    <p class="fw-bold mb-0">
                        @if ($turma->sala)
                            {{ $turma->sala->codigo }}{{ $turma->sala->bloco ? ' · '.$turma->sala->bloco : '' }}
                            <span class="small text-muted">({{ $turma->sala->capacidade }} lugares)</span>
                        @else
                            —
                        @endif
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Capacidade Máxima</p>
                    <p class="fw-bold mb-0">{{ $turma->capacidade_maxima }} alunos</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Alunos Matriculados</p>
                    <p class="fw-bold mb-0">
                        <span class="badge text-bg-info">
                            {{ $turma->matriculas->where('estado', 'ativa')->count() }} / {{ $turma->capacidade_maxima }}
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Lista de Alunos --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-people-fill"></i> Alunos Matriculados
            </h5>
            @if (in_array(Auth::user()->perfil, ['admin', 'direcao', 'secretaria']))
                <a href="{{ route('matriculas.create') }}?turma_id={{ $turma->id }}" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg"></i> Matricular
                </a>
            @endif
        </div>
        <div class="card-body">

            @if ($turma->matriculas()->where('estado', 'ativa')->count() > 0)
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Nº Matrícula</th>
                                <th>Nome</th>
                                <th>Sexo</th>
                                <th>Data</th>
                                @if ($podeMatricular)<th>Ações</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($turma->matriculas()->where('estado', 'ativa')->with('aluno')->get() as $matricula)
                                <tr>
                                    <td>{{ $matricula->aluno->numero_matricula ?? '—' }}</td>
                                    <td>
                                        @if ($podeMatricular)
                                            <a href="{{ route('alunos.show', $matricula->aluno) }}">{{ $matricula->aluno->nome_completo ?? '—' }}</a>
                                        @else
                                            {{ $matricula->aluno->nome_completo ?? '—' }}
                                        @endif
                                    </td>
                                    <td>{{ $matricula->aluno->sexo ?? '—' }}</td>
                                    <td>{{ $matricula->data_matricula?->format('d/m/Y') }}</td>
                                    @if ($podeMatricular)
                                    <td>
                                        <form method="POST"
                                              action="{{ route('matriculas.destroy', $matricula) }}"
                                              onsubmit="return confirm('Remover este aluno da turma?');"
                                              class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted text-center py-3 mb-0">
                    Nenhum aluno matriculado nesta turma.
                </p>
            @endif

        </div>
    </div>
</x-app-layout>