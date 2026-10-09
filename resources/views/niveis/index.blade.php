<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Níveis de Ensino</h2>
            <p class="text-muted mb-0">Ex: Ensino Primário, I Ciclo, II Ciclo</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('niveis.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Novo Nível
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
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th style="width: 100px">Ordem</th>
                            <th>Nome</th>
                            <th>Classes</th>
                            <th style="width: 200px">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($niveis as $nivel)
                            <tr>
                                <td>
                                    <span class="badge text-bg-secondary">{{ $nivel->ordem }}</span>
                                </td>
                                <td><strong>{{ $nivel->nome }}</strong></td>
                                <td>
                                    <span class="badge text-bg-info">
                                        {{ $nivel->classes_count }} classes
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('niveis.edit', $nivel) }}"
                                           class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('niveis.destroy', $nivel) }}"
                                              onsubmit="return confirm('Eliminar o nível {{ $nivel->nome }}?');"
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
                                <td colspan="4" class="text-center text-muted py-4">
                                    Nenhum nível criado ainda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $niveis->links() }}
            </div>
        </div>
    </div>
</x-app-layout>