<x-app-layout>
    <style>
        .lista-alunos-page .page-kicker {
            color: var(--bs-secondary-color);
            font-size: .8rem;
            font-weight: 600;
            margin-bottom: .25rem;
        }
        .lista-alunos-page .class-summary {
            background: var(--bs-tertiary-bg);
            border: 1px solid var(--bs-border-color);
            border-radius: .375rem;
        }
        .lista-alunos-page .summary-label {
            color: var(--bs-secondary-color);
            font-size: .78rem;
            margin-bottom: .2rem;
        }
        .lista-alunos-page .summary-value {
            font-size: .95rem;
            font-weight: 600;
            margin-bottom: 0;
        }
        .lista-alunos-page .table th {
            background: var(--bs-tertiary-bg);
            color: var(--bs-secondary-color);
            font-size: .78rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .lista-alunos-page .student-number {
            color: var(--bs-secondary-color);
            font-variant-numeric: tabular-nums;
            width: 56px;
        }
        .lista-alunos-page .student-id {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .lista-alunos-page .empty-state {
            color: var(--bs-secondary-color);
            padding: 3rem 1rem;
            text-align: center;
        }
        @media print {
            @page { margin: 16mm; }
            body { background: #fff !important; color: #111 !important; }
            .app-header, .app-sidebar, .app-content-header, .app-footer,
            .page-actions, .sidebar-overlay { display: none !important; }
            .app-wrapper, .app-main, .app-content, .container-fluid {
                margin: 0 !important;
                min-height: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
            .lista-alunos-page .class-summary,
            .lista-alunos-page .card {
                background: #fff !important;
                border-color: #bbb !important;
                box-shadow: none !important;
            }
            .lista-alunos-page .table th { background: #eee !important; }
            .lista-alunos-page .table tr { break-inside: avoid; }
            .lista-alunos-page .card-header { border-bottom: 1px solid #bbb !important; }
        }
    </style>

    <div class="lista-alunos-page">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <p class="page-kicker">{{ $turma->anoLectivo->designacao ?? 'Ano letivo' }} · {{ $turma->classe->nome ?? 'Classe' }}</p>
                <h2 class="fs-4 mb-1">Lista de alunos · {{ $turma->nome }}</h2>
                <p class="text-body-secondary mb-0">
                    @if ($turma->curso)
                        {{ $turma->curso->nome }} ·
                    @endif
                    Emitida em {{ now()->format('d/m/Y') }}
                </p>
            </div>

            <div class="page-actions d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i> Imprimir
                </button>
                <a href="{{ route('turmas.alunos.pdf', $turma) }}" class="btn btn-outline-danger">
                    <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i> PDF
                </a>
                <a href="{{ route('turmas.alunos.excel', $turma) }}" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-spreadsheet me-1" aria-hidden="true"></i> Excel
                </a>
                <a href="{{ route('turmas.alunos.word', $turma) }}" class="btn btn-outline-primary">
                    <i class="bi bi-file-earmark-word me-1" aria-hidden="true"></i> Word
                </a>
                <a href="{{ route('turmas.alunos.csv', $turma) }}" class="btn btn-outline-dark">
                    <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i> CSV
                </a>
                <a href="{{ route('turmas.show', $turma) }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar
                </a>
            </div>
        </div>

        <div class="class-summary row g-0 mb-4">
            <div class="col-6 col-lg-3 p-3 border-end">
                <p class="summary-label">Turma</p>
                <p class="summary-value">{{ $turma->nome }}</p>
            </div>
            <div class="col-6 col-lg-3 p-3 border-end">
                <p class="summary-label">Classe</p>
                <p class="summary-value">{{ $turma->classe->nome ?? '—' }}</p>
            </div>
            <div class="col-6 col-lg-3 p-3 border-end">
                <p class="summary-label">Ano letivo</p>
                <p class="summary-value">{{ $turma->anoLectivo->designacao ?? '—' }}</p>
            </div>
            <div class="col-6 col-lg-3 p-3 border-end">
                <p class="summary-label">Sala</p>
                <p class="summary-value">{{ $turma->sala?->codigo ?? '—' }}</p>
            </div>
            <div class="col-6 col-lg-3 p-3">
                <p class="summary-label">Alunos ativos</p>
                <p class="summary-value">{{ $matriculas->count() }}</p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="fs-6 mb-0"><i class="bi bi-people me-2" aria-hidden="true"></i>Alunos matriculados</h3>
                <span class="badge text-bg-secondary">{{ $matriculas->count() }}</span>
            </div>
            @if ($matriculas->isEmpty())
                <div class="empty-state">
                    <i class="bi bi-person-x fs-3 d-block mb-2" aria-hidden="true"></i>
                    <p class="mb-0">Não há alunos com matrícula ativa nesta turma.</p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="student-number text-end">Nº</th>
                                <th>Nº de matrícula</th>
                                <th>Nome do aluno</th>
                                <th>Data da matrícula</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($matriculas as $matricula)
                                <tr>
                                    <td class="student-number text-end">{{ $loop->iteration }}</td>
                                    <td class="student-id">{{ $matricula->aluno->numero_matricula }}</td>
                                    <td class="fw-semibold">{{ $matricula->aluno->nome_completo }}</td>
                                    <td>{{ $matricula->data_matricula?->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>