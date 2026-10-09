<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Anos Lectivos</h2>
            <p class="text-muted mb-0">Ex: 2025/2026, 2026/2027</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('ano_lectivos.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Novo Ano Lectivo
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
                            <th>Designação</th>
                            <th>Data Início</th>
                            <th>Data Fim</th>
                            <th>Turmas</th>
                            <th>Matrículas</th>
                            <th>Estado</th>
                            <th style="width: 200px">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($anosLectivos as $ano)
                            <tr>
                                <td><strong>{{ $ano->designacao }}</strong></td>
                                <td>{{ $ano->data_inicio?->format('d/m/Y') }}</td>
                                <td>{{ $ano->data_fim?->format('d/m/Y') }}</td>
                                <td><span class="badge text-bg-info">{{ $ano->turmas_count }}</span></td>
                                <td><span class="badge text-bg-warning">{{ $ano->matriculas_count }}</span></td>
                                <td>
                                    @if($ano->ativo)
                                        <span class="badge text-bg-success">Ativo</span>
                                    @else
                                        <span class="badge text-bg-secondary">Inativo</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('ano_lectivos.edit', $ano) }}"
                                           class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('ano_lectivos.toggle', $ano) }}"
                                              class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-secondary" title="Ativar/Inativar">
                                                <i class="bi bi-toggle-{{ $ano->ativo ? 'on' : 'off' }}"></i>
                                            </button>
                                        </form>
                                        <form method="POST"
                                              action="{{ route('ano_lectivos.destroy', $ano) }}"
                                              onsubmit="return confirm('Eliminar o ano lectivo {{ $ano->designacao }}?');"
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
                                <td colspan="7" class="text-center text-muted py-4">
                                    Nenhum ano lectivo criado ainda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $anosLectivos->links() }}
            </div>
        </div>
    </div>
</x-app-layout>