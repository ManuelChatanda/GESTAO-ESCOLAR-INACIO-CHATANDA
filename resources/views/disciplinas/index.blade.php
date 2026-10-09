<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Lista de Disciplinas</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('disciplinas.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Nova Disciplina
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

            {{-- Filtros --}}
            <form method="GET" class="mb-3">
                <div class="row g-2">

                    <div class="col-md-4">
                        <input type="text" name="pesquisa" value="{{ request('pesquisa') }}"
                               placeholder="Pesquisar por nome ou código..."
                               class="form-control">
                    </div>

                    <div class="col-md-3">
                        <select name="classe_id" class="form-select">
                            <option value="">-- Todas as classes --</option>
                            @foreach ($classes as $c)
                                <option value="{{ $c->id }}" @selected(request('classe_id') == $c->id)>
                                    {{ $c->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <select name="curso_id" class="form-select">
                            <option value="">-- Todos os cursos --</option>
                            @foreach ($cursos as $c)
                                <option value="{{ $c->id }}" @selected(request('curso_id') == $c->id)>
                                    {{ $c->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary w-100">
                            <i class="bi bi-search"></i> Filtrar
                        </button>
                    </div>

                </div>
            </form>

            {{-- Tabela --}}
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nome</th>
                            <th>Classe</th>
                            <th>Curso</th>
                            <th>Turmas</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($disciplinas as $disciplina)
                            <tr>
                                <td><span class="badge text-bg-secondary">{{ $disciplina->codigo }}</span></td>
                                <td><strong>{{ $disciplina->nome }}</strong></td>
                                <td>{{ $disciplina->classe->nome ?? '—' }}</td>
                                <td>
                                    @if($disciplina->curso)
                                        <span class="badge text-bg-info">{{ $disciplina->curso->nome }}</span>
                                    @else
                                        <span class="badge text-bg-light text-dark">Comum</span>
                                    @endif
                                </td>
                                <td>{{ $disciplina->turmas->count() }}</td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('disciplinas.show', $disciplina) }}"
                                           class="btn btn-info" title="Ver">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('disciplinas.edit', $disciplina) }}"
                                           class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('disciplinas.destroy', $disciplina) }}"
                                              onsubmit="return confirm('Eliminar a disciplina {{ $disciplina->nome }}?');"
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
                                    Nenhuma disciplina encontrada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $disciplinas->links() }}
            </div>

        </div>
    </div>
</x-app-layout>