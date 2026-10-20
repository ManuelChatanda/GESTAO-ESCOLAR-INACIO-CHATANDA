<x-app-layout>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <h2 class="fs-4 mb-1">Salas</h2>
            <p class="text-body-secondary mb-0">Cadastre os espaços e associe-os às turmas.</p>
        </div>
        <a href="{{ route('salas.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Nova sala
        </a>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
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

    <div class="card">
        <div class="card-body">
            <form method="GET" action="{{ route('salas.index') }}" class="row g-2 mb-3">
                <div class="col-md-7">
                    <label class="visually-hidden" for="pesquisa">Pesquisar sala</label>
                    <input id="pesquisa" type="search" name="pesquisa" value="{{ request('pesquisa') }}"
                           class="form-control" placeholder="Código ou bloco">
                </div>
                <div class="col-md-3">
                    <label class="visually-hidden" for="estado">Estado</label>
                    <select id="estado" name="estado" class="form-select">
                        <option value="">Todas as salas</option>
                        <option value="ativo" @selected(request('estado') === 'ativo')>Ativas</option>
                        <option value="inativo" @selected(request('estado') === 'inativo')>Inativas</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary flex-grow-1" aria-label="Pesquisar">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                    <a href="{{ route('salas.index') }}" class="btn btn-outline-secondary" aria-label="Limpar filtros">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Bloco/edifício</th>
                            <th>Capacidade</th>
                            <th>Turmas associadas</th>
                            <th>Estado</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($salas as $sala)
                            <tr>
                                <td class="fw-semibold">{{ $sala->codigo }}</td>
                                <td>{{ $sala->bloco ?: '—' }}</td>
                                <td>{{ $sala->capacidade }} lugares</td>
                                <td>{{ $sala->turmas_count }}</td>
                                <td>
                                    <span class="badge {{ $sala->ativo ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $sala->ativo ? 'Ativa' : 'Inativa' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('salas.edit', $sala) }}" class="btn btn-sm btn-outline-primary" title="Editar sala">
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="{{ route('salas.toggle', $sala) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="{{ $sala->ativo ? 'Inativar' : 'Ativar' }} sala">
                                            <i class="bi {{ $sala->ativo ? 'bi-pause' : 'bi-play' }}" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                    @if ($sala->turmas_count === 0)
                                        <form method="POST" action="{{ route('salas.destroy', $sala) }}" class="d-inline"
                                              onsubmit="return confirm('Eliminar a sala {{ $sala->codigo }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar sala">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-body-secondary py-4">Nenhuma sala encontrada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">{{ $salas->links() }}</div>
        </div>
    </div>
</x-app-layout>