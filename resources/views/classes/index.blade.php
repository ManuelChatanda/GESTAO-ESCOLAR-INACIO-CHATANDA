<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Classes</h2>
            <p class="text-muted mb-0">Ex: 1ª Classe a 13ª Classe</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('classes.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Nova Classe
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
                <div class="row g-2">
                    <div class="col-md-5">
                        <input type="text" name="pesquisa" value="{{ request('pesquisa') }}"
                               placeholder="Pesquisar por nome..."
                               class="form-control">
                    </div>
                    <div class="col-md-4">
                        <select name="nivel_ensino_id" class="form-select">
                            <option value="">-- Todos os níveis --</option>
                            @foreach ($niveis as $n)
                                <option value="{{ $n->id }}" @selected(request('nivel_ensino_id') == $n->id)>
                                    {{ $n->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-secondary w-100">
                            <i class="bi bi-search"></i> Filtrar
                        </button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th style="width: 80px">Ordem</th>
                            <th>Nome</th>
                            <th>Nível</th>
                            <th>Turmas</th>
                            <th style="width: 150px">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classes as $classe)
                            <tr>
                                <td><span class="badge text-bg-secondary">{{ $classe->ordem }}</span></td>
                                <td><strong>{{ $classe->nome }}</strong></td>
                                <td>
                                    @if($classe->nivelEnsino)
                                        <span class="badge text-bg-info">{{ $classe->nivelEnsino->nome }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge text-bg-warning">{{ $classe->turmas_count }}</span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('classes.edit', $classe) }}"
                                           class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('classes.destroy', $classe) }}"
                                              onsubmit="return confirm('Eliminar a classe {{ $classe->nome }}?');"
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
                                <td colspan="5" class="text-center text-muted py-4">
                                    Nenhuma classe encontrada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $classes->links() }}
            </div>
        </div>
    </div>
</x-app-layout>