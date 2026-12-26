<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Ficha do Aluno</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.documentos.index', $aluno) }}" class="btn btn-outline-primary">
                <i class="bi bi-folder2-open"></i> Documentos
            </a>
            <a href="{{ route('documentos-escolares.index', ['pesquisa' => $aluno->numero_matricula]) }}" class="btn btn-outline-info">
                <i class="bi bi-file-earmark-person"></i> Emitir documentos
            </a>
            <a href="{{ route('financeiro.alunos.extrato', $aluno) }}" class="btn btn-outline-success">
                <i class="bi bi-cash-stack"></i> Extrato financeiro
            </a>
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
                @foreach ([
                    'Identificador Único do Aluno' => $aluno->identificador_unico,
                    'Nacionalidade' => $aluno->nacionalidade,
                    'Naturalidade' => implode(', ', array_filter([$aluno->naturalidade, $aluno->provincia])),
                    'Filiação' => implode(' e ', array_filter([$aluno->nome_pai, $aluno->nome_mae])),
                ] as $nome => $valor)
                    <div class="col-md-6">
                        <p class="text-muted small mb-0">{{ $nome }}</p>
                        <p class="fw-medium mb-0">{{ $valor ?: '—' }}</p>
                    </div>
                @endforeach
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
            </div>
        </div>
    </div>

    {{-- Matrícula do ano letivo atual --}}
    @php
        $anoActivo = \App\Models\AnoLectivo::where('ativo', true)->first();
        $matriculasDoAluno = $aluno->matriculas->sortByDesc(
            fn ($matricula) => $matricula->anoLectivo?->data_inicio?->timestamp ?? 0
        );
        $matriculaActiva = $matriculasDoAluno->first(
            fn ($matricula) => $matricula->estado === 'ativa' && $matricula->anoLectivo?->ativo
        );
        $matriculaNoAnoActivo = $matriculasDoAluno->first(
            fn ($matricula) => $matricula->ano_lectivo_id === $anoActivo?->id
        );
    @endphp

    <div class="card mb-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="bi bi-building"></i> Matrícula do Ano Letivo Atual
                @if ($anoActivo)
                    <span class="text-muted small">({{ $anoActivo->designacao }})</span>
                @endif
            </h5>
            <div class="d-flex gap-2">
                @if ($matriculaActiva)
                    <a href="{{ route('matriculas.transferir.create', $matriculaActiva) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-arrow-left-right"></i> Transferir de turma
                    </a>
                @elseif ($matriculasDoAluno->isEmpty())
                    <a href="{{ route('matriculas.create', $aluno) }}" class="btn btn-sm btn-primary">
                        <i class="bi bi-person-plus"></i> Matrícula inicial
                    </a>
                @elseif (!$matriculaNoAnoActivo)
                    <a href="{{ route('matriculas.renovar.create', $aluno) }}" class="btn btn-sm btn-warning">
                        <i class="bi bi-arrow-repeat"></i> Renovar matrícula
                    </a>
                @else
                    <span class="badge text-bg-secondary">
                        Matrícula {{ $matriculaNoAnoActivo->estado }}
                    </span>
                @endif
            </div>
        </div>
        <div class="card-body">
            @if ($matriculaActiva)
                <div class="row g-3">
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Turma</p>
                        <p class="fw-bold mb-0">{{ $matriculaActiva->turma->nome ?? '—' }}</p>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Classe</p>
                        <p class="fw-bold mb-0">{{ $matriculaActiva->turma->classe->nome ?? '—' }}</p>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted small mb-0">Ano Lectivo</p>
                        <p class="fw-bold mb-0">{{ $matriculaActiva->anoLectivo->designacao ?? '—' }}</p>
                    </div>
                </div>
            @else
                <p class="text-muted text-center py-2 mb-0">
                    @if ($matriculaNoAnoActivo && $matriculaNoAnoActivo->estado !== 'ativa')
                        A matrícula deste aluno no ano letivo atual está <strong>{{ $matriculaNoAnoActivo->estado }}</strong>.
                    @elseif ($matriculasDoAluno->isNotEmpty())
                        O aluno tem histórico mas ainda não foi renovada a matrícula para o ano letivo atual.
                    @else
                        Este aluno ainda não tem matrícula.
                    @endif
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
                    <table class="table table-sm table-striped align-middle">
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
                            @foreach ($matriculasDoAluno as $m)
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
                                        @if ($m->estado === 'ativa' && $m->anoLectivo?->ativo)
                                            <a href="{{ route('matriculas.transferir.create', $m) }}" class="btn btn-sm btn-outline-primary" title="Transferir de turma">
                                                <i class="bi bi-arrow-left-right"></i>
                                            </a>
                                            <form method="POST" action="{{ route('matriculas.destroy', $m) }}"
                                                  onsubmit="return confirm('Cancelar esta matrícula?');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Cancelar matrícula">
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
</x-app-layout>