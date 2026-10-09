<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Ficha do Aluno</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.edit', $aluno) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <a href="{{ route('alunos.index') }}" class="btn btn-secondary">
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

    {{-- Dados Pessoais --}}
    <div class="card mb-3">
        <div class="card-body">
            <div class="mb-3 pb-3 border-bottom">
                <h3 class="mb-1">{{ $aluno->nome_completo }}</h3>
                <p class="text-muted mb-2">
                    Matrícula: <strong>{{ $aluno->numero_matricula }}</strong>
                </p>
                @if($aluno->estado === 'ativo')
                    <span class="badge text-bg-success">Ativo</span>
                @else
                    <span class="badge text-bg-secondary">{{ ucfirst($aluno->estado) }}</span>
                @endif
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <p class="text-muted small mb-0">Data de Nascimento</p>
                    <p class="fw-medium mb-0">{{ $aluno->data_nascimento?->format('d/m/Y') }}</p>
                </div>
                <div class="col-md-6">
                    <p class="text-muted small mb-0">Sexo</p>
                    <p class="fw-medium mb-0">{{ $aluno->sexo === 'M' ? 'Masculino' : 'Feminino' }}</p>
                </div>
                <div class="col-md-6">
                    <p class="text-muted small mb-0">Nº do BI</p>
                    <p class="fw-medium mb-0">{{ $aluno->numero_bi }}</p>
                </div>
                <div class="col-md-6">
                    <p class="text-muted small mb-0">Morada</p>
                    <p class="fw-medium mb-0">{{ $aluno->morada ?? '—' }}</p>
                </div>
                <div class="col-md-6">
                    <p class="text-muted small mb-0">Encarregado</p>
                    <p class="fw-medium mb-0">{{ $aluno->nome_encarregado }}</p>
                </div>
                <div class="col-md-6">
                    <p class="text-muted small mb-0">Contacto</p>
                    <p class="fw-medium mb-0">{{ $aluno->contacto_encarregado }}</p>
                </div>
                @if ($aluno->email_encarregado)
                    <div class="col-12">
                        <p class="text-muted small mb-0">Email do Encarregado</p>
                        <p class="fw-medium mb-0">{{ $aluno->email_encarregado }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Turma Atual + Botão de Matrícula --}}
    @php
        $matriculaAtiva = $aluno->matriculas()
            ->where('estado', 'ativa')
            ->with(['turma.classe', 'anoLectivo'])
            ->latest()
            ->first();
    @endphp

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-building"></i> Turma Atual
            </h5>
            <a href="{{ route('matriculas.create', $aluno) }}" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg"></i>
                {{ $matriculaAtiva ? 'Trocar Turma' : 'Matricular em Turma' }}
            </a>
        </div>
        <div class="card-body">
            @if ($matriculaAtiva)
                <div class="row g-3">
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Turma</p>
                        <p class="fw-bold mb-0">{{ $matriculaAtiva->turma->nome ?? '—' }}</p>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Classe</p>
                        <p class="fw-bold mb-0">{{ $matriculaAtiva->turma->classe->nome ?? '—' }}</p>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Ano Lectivo</p>
                        <p class="fw-bold mb-0">{{ $matriculaAtiva->anoLectivo->designacao ?? '—' }}</p>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Data de Matrícula</p>
                        <p class="fw-bold mb-0">{{ $matriculaAtiva->data_matricula?->format('d/m/Y') }}</p>
                    </div>
                </div>
            @else
                <p class="text-muted text-center py-2 mb-0">
                    Este aluno ainda não está matriculado em nenhuma turma.
                </p>
            @endif
        </div>
    </div>

    {{-- Histórico de Matrículas --}}
    @if ($aluno->matriculas->count() > 0)
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history"></i> Histórico de Matrículas
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Ano Lectivo</th>
                                <th>Turma</th>
                                <th>Classe</th>
                                <th>Data</th>
                                <th>Estado</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($aluno->matriculas()->with(['turma.classe', 'anoLectivo'])->latest()->get() as $m)
                                <tr>
                                    <td>{{ $m->anoLectivo->designacao ?? '—' }}</td>
                                    <td>{{ $m->turma->nome ?? '—' }}</td>
                                    <td>{{ $m->turma->classe->nome ?? '—' }}</td>
                                    <td>{{ $m->data_matricula?->format('d/m/Y') }}</td>
                                    <td>
                                        @php
                                            $cores = [
                                                'ativa' => 'success',
                                                'transferida' => 'warning',
                                                'cancelada' => 'danger',
                                            ];
                                            $cor = $cores[$m->estado] ?? 'secondary';
                                        @endphp
                                        <span class="badge text-bg-{{ $cor }}">
                                            {{ ucfirst($m->estado) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($m->estado === 'ativa')
                                            <form method="POST"
                                                  action="{{ route('matriculas.destroy', $m) }}"
                                                  onsubmit="return confirm('Cancelar esta matrícula?');"
                                                  class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-x-lg"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Zona de Perigo --}}
    @if ($aluno->estado === 'ativo')
        <div class="card border-danger">
            <div class="card-body">
                <h4 class="text-danger mb-2">
                    <i class="bi bi-exclamation-triangle"></i> Zona de Perigo
                </h4>
                <p class="text-muted small mb-3">
                    Inativar o aluno (transferência, desistência ou conclusão). O histórico escolar é preservado.
                </p>
                <form method="POST" action="{{ route('alunos.destroy', $aluno) }}"
                      onsubmit="return confirm('Tem a certeza que deseja inativar este aluno?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-x-circle"></i> Inativar Aluno
                    </button>
                </form>
            </div>
        </div>
    @endif
</x-app-layout>