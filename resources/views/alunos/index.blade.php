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

    {{-- Filtros --}}
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('alunos.index') }}">
                <div class="row g-3">
                    <div class="col-md-3">
                        <input type="text" name="pesquisa" value="{{ request('pesquisa') }}"
                               placeholder="Nome, Nº matrícula ou BI..."
                               class="form-control">
                    </div>
                    <div class="col-md-2">
                        <select name="tipo_aluno" class="form-select">
                            <option value="">Tipo (todos)</option>
                            <option value="novo" @selected(request('tipo_aluno') == 'novo')>🆕 Novo</option>
                            <option value="antigo" @selected(request('tipo_aluno') == 'antigo')>🔄 Antigo</option>
                            <option value="transferido" @selected(request('tipo_aluno') == 'transferido')>🔁 Transferido</option>
                            <option value="concluinte" @selected(request('tipo_aluno') == 'concluinte')>🎓 Concluinte</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="turma_id" class="form-select">
                            <option value="">Turma (todas)</option>
                            @foreach ($turmas as $t)
                                <option value="{{ $t->id }}" @selected(request('turma_id') == $t->id)>
                                    {{ $t->nome }} — {{ $t->anoLectivo->designacao ?? '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="ano_lectivo_id" class="form-select">
                            <option value="">Ano letivo</option>
                            @foreach ($anosLectivos as $a)
                                <option value="{{ $a->id }}" @selected(request('ano_lectivo_id') == $a->id)>
                                    {{ $a->designacao }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Filtrar
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Formulário de renovação em lote --}}
    <form method="POST" action="{{ route('alunos.renovar-lote') }}" id="formRenovarLote">
        @csrf

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Alunos ({{ $alunos->total() }})</strong>
                <button type="submit" class="btn btn-warning btn-sm"
                        onclick="return confirm('Renovar os alunos selecionados?')">
                    <i class="bi bi-arrow-repeat"></i> Renovar Selecionados
                </button>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle">
                        <thead>
                            <tr>
                                <th style="width: 40px;">
                                    <input type="checkbox" id="selectAll">
                                </th>
                                <th>Nº Matrícula</th>
                                <th>Nome</th>
                                <th>Tipo</th>
                                <th>Sexo</th>
                                <th>Estado</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($alunos as $aluno)
                                <tr>
                                    <td>
                                        <input type="checkbox" name="alunos[]" value="{{ $aluno->id }}">
                                    </td>
                                    <td>{{ $aluno->numero_matricula }}</td>
                                    <td>{{ $aluno->nome_completo }}</td>
                                    <td>
                                        @if ($aluno->tipo_aluno === 'novo')
                                            <span class="badge bg-primary">🆕 Novo</span>
                                        @elseif ($aluno->tipo_aluno === 'antigo')
                                            <span class="badge bg-warning text-dark">🔄 Antigo</span>
                                        @elseif ($aluno->tipo_aluno === 'transferido')
                                            <span class="badge bg-info">🔁 Transferido</span>
                                        @elseif ($aluno->tipo_aluno === 'concluinte')
                                            <span class="badge bg-secondary">🎓 Concluinte</span>
                                        @endif
                                    </td>
                                    <td>{{ $aluno->sexo }}</td>
                                    <td>
                                        @if ($aluno->estado === 'ativo')
                                            <span class="badge text-bg-success">Ativo</span>
                                        @else
                                            <span class="badge text-bg-secondary">{{ ucfirst($aluno->estado) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('alunos.show', $aluno) }}" class="btn btn-sm btn-info">
                                            <i class="bi bi-eye"></i> Ver
                                        </a>
                                        <a href="{{ route('alunos.edit', $aluno) }}" class="btn btn-sm btn-warning">
                                            <i class="bi bi-pencil"></i> Editar
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">
                                        Nenhum aluno encontrado.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                ggg

                <div class="mt-3">
                    {{ $alunos->links() }}
                </div>
            </div>
        </div>
    </form>

    <script>
        document.getElementById('selectAll')?.addEventListener('change', function() {
            document.querySelectorAll('input[name="alunos[]"]').forEach(cb => {
                cb.checked = this.checked;
            });
        });
    </script>
</x-app-layout>