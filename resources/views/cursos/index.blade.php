<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Lista de Cursos</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('cursos.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Novo Curso
            </a>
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
                           placeholder="Pesquisar por nome ou código..."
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
                            <th>Código</th>
                            <th>Nome</th>
                            <th>Turmas</th>
                            <th>Disciplinas</th>
                            <th>Estado</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cursos as $curso)
                            <tr>
                                <td><span class="badge text-bg-secondary">{{ $curso->codigo }}</span></td>
                                <td><strong>{{ $curso->nome }}</strong></td>
                                <td>{{ $curso->turmas->count() }}</td>
                                <td>{{ $curso->disciplinas->count() }}</td>
                                <td>
                                    @if($curso->ativo)
                                        <span class="badge text-bg-success">Ativo</span>
                                    @else
                                        <span class="badge text-bg-secondary">Inativo</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('cursos.show', $curso) }}"
                                           class="btn btn-info" title="Ver">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('cursos.edit', $curso) }}"
                                           class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('cursos.destroy', $curso) }}"
                                              onsubmit="return confirm('Eliminar o curso {{ $curso->nome }}?');"
                                              class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger" title="Eliminar">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    Nenhum curso criado ainda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $cursos->links() }}
            </div>

        </div>
    </div>
</x-app-layout>