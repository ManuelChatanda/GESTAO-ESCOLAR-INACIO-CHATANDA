<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Lista de Alunos</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Matricular Aluno
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card">
        <div class="card-body">

            {{-- Pesquisa --}}
            <form method="GET" class="mb-3">
                <div class="input-group">
                    <input type="text" name="pesquisa" value="{{ request('pesquisa') }}"
                           placeholder="Pesquisar por nome, nº matrícula ou BI..."
                           class="form-control">
                    <button type="submit" class="btn btn-secondary">
                        <i class="bi bi-search"></i> Pesquisar
                    </button>
                </div>
            </form>

            {{-- Tabela --}}
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nº Matrícula</th>
                            <th>Nome</th>
                            <th>Sexo</th>
                            <th>Estado</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($alunos as $aluno)
                            <tr>
                                <td>{{ $aluno->numero_matricula }}</td>
                                <td>{{ $aluno->nome_completo }}</td>
                                <td>{{ $aluno->sexo }}</td>
                                <td>
                                    @if($aluno->estado === 'ativo')
                                        <span class="badge text-bg-success">Ativo</span>
                                    @else
                                        <span class="badge text-bg-secondary">{{ ucfirst($aluno->estado) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('alunos.show', $aluno) }}"
                                       class="btn btn-sm btn-info">
                                        <i class="bi bi-eye"></i> Ver
                                    </a>
                                    <a href="{{ route('alunos.edit', $aluno) }}"
                                       class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i> Editar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Nenhum aluno matriculado ainda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $alunos->links() }}
            </div>

        </div>
    </div>
</x-app-layout>