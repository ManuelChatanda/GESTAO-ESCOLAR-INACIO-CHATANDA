<x-app-layout>
    @php
        $podeGerir = in_array(Auth::user()->perfil, ['admin', 'direcao'], true);
        $podeMatricular = $podeGerir || Auth::user()->perfil === 'secretaria';
    @endphp
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Lista de Turmas</h2>
        </div>
        <div class="col-md-4 text-end">
            @if ($podeGerir)
                <a href="{{ route('turmas.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Nova Turma
                </a>
            @endif
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-body">

            <form method="GET" class="mb-3">
                <div class="input-group">
                    <input type="text" name="pesquisa" value="{{ request('pesquisa') }}"
                           placeholder="Pesquisar por nome da turma ou classe..."
                           class="form-control">
                    <button type="submit" class="btn btn-secondary">
                        <i class="bi bi-search"></i> Pesquisar
                    </button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Turma</th>
                            <th>Turno</th>
                            <th>Classe</th>
                            <th>Curso</th>
                            <th>Sala</th>
                            <th>Ano Lectivo</th>
                            <th>Capacidade</th>
                            <th>Alunos</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($turmas as $turma)
                            <tr>
                                <td><strong>{{ $turma->nome }}</strong></td>
                                <td>
                                    {{-- BADGE DO TURNO --}}
                                    @if($turma->turno)
                                        @php
                                            $corTurno = match($turma->turno) {
                                                'Manhã' => 'warning',
                                                'Tarde' => 'info',
                                                'Noite' => 'dark',
                                                default => 'secondary',
                                            };
                                        @endphp
                                        <span class="badge text-bg-{{ $corTurno }}">
                                            <i class="bi bi-clock-fill"></i> {{ $turma->turno }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>{{ $turma->classe->nome ?? '—' }}</td>
                                <td>
                                    @if($turma->curso)
                                        <span class="badge text-bg-primary">
                                            <i class="bi bi-mortarboard-fill"></i> {{ $turma->curso->nome }}
                                        </span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>{{ $turma->sala?->codigo ?? '—' }}</td>
                                <td>{{ $turma->anoLectivo->designacao ?? '—' }}</td>
                                <td>{{ $turma->capacidade_maxima }} alunos</td>
                                <td>
                                    <span class="badge text-bg-info">
                                        {{ $turma->matriculas->where('estado', 'ativa')->count() ?? 0 }} / {{ $turma->capacidade_maxima }}
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        {{-- Ver --}}
                                        <a href="{{ route('turmas.show', $turma) }}"
                                           class="btn btn-info" title="Ver ficha">
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        @if ($podeGerir)
                                        {{-- Editar --}}
                                        <a href="{{ route('turmas.edit', $turma) }}"
                                           class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        @endif

                                        @if ($podeMatricular)
                                        {{-- Configuração --}}
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-secondary dropdown-toggle"
                                                    data-bs-toggle="dropdown"
                                                    title="Configurações">
                                                <i class="bi bi-gear-fill"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end">
                                                <li>
                                                    <h6 class="dropdown-header">Ações da Turma</h6>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item"
                                                       href="{{ route('matriculas.create') }}?turma_id={{ $turma->id }}">
                                                        <i class="bi bi-person-plus-fill text-success"></i>
                                                        Matricular Aluno
                                                    </a>
                                                </li>
                                                @if ($podeGerir)
                                                <li>
                                                    <a class="dropdown-item"
                                                       href="{{ route('turmas.disciplinas', $turma) }}">
                                                        <i class="bi bi-book-fill text-primary"></i>
                                                        Gerir Disciplinas
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form method="POST"
                                                          action="{{ route('turmas.destroy', $turma) }}"
                                                          onsubmit="return confirm('Eliminar a turma {{ $turma->nome }}? Esta ação não pode ser desfeita.');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="dropdown-item text-danger">
                                                            <i class="bi bi-trash"></i>
                                                            Eliminar Turma
                                                        </button>
                                                    </form>
                                                </li>
                                                @endif
                                            </ul>
                                        </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    Nenhuma turma criada ainda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $turmas->links() }}
            </div>

        </div>
    </div>
</x-app-layout>