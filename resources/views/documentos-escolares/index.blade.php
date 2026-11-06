<x-app-layout>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h2 class="fs-4 mb-1">Documentos escolares</h2>
            <p class="text-muted mb-0">Emita declarações, certificados, boletins e cartões a partir do histórico de matrícula.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('documentos-escolares.index') }}" class="row g-2">
                <div class="col-md-9">
                    <label class="form-label" for="pesquisa">Pesquisar aluno</label>
                    <input class="form-control" id="pesquisa" name="pesquisa" value="{{ request('pesquisa') }}"
                           placeholder="Nome ou número de matrícula" maxlength="100">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">
                        <i class="bi bi-search"></i> Pesquisar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong>Matrículas encontradas ({{ $matriculas->total() }})</strong></div>
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Aluno</th>
                        <th>Turma / ano letivo</th>
                        <th>Estado</th>
                        <th>Emitir documento</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($matriculas as $matricula)
                        <tr>
                            <td>
                                <strong>{{ $matricula->aluno->nome_completo }}</strong>
                                <div class="small text-muted">N.º {{ $matricula->aluno->numero_matricula }}</div>
                            </td>
                            <td>
                                {{ $matricula->turma->nome }} — {{ $matricula->turma->classe->nome ?? '—' }}
                                <div class="small text-muted">{{ $matricula->anoLectivo->designacao ?? '—' }}</div>
                            </td>
                            <td>{{ ucfirst($matricula->estado) }}</td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('documentos-escolares.declaracao-notas', $matricula) }}">
                                        Declaração de notas
                                    </a>
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('documentos-escolares.declaracao-frequencia', $matricula) }}">
                                        Declaração sem notas
                                    </a>
                                    <a class="btn btn-sm btn-outline-dark" href="{{ route('documentos-escolares.cartao', $matricula) }}">
                                        Cartão
                                    </a>
                                    @if ($matricula->resultadoAnual?->confirmado && $matricula->resultadoAnual?->resultado === 'conclui')
                                        <a class="btn btn-sm btn-outline-warning" href="{{ route('documentos-escolares.certificado', $matricula) }}">
                                            Certificado
                                        </a>
                                    @else
                                        <span class="small text-muted align-self-center" title="Requer conclusão confirmada pela Direcção">
                                            Certificado indisponível
                                        </span>
                                    @endif
                                </div>
                                <form method="GET" action="{{ route('documentos-escolares.boletim', $matricula) }}" class="d-flex gap-1 mt-2">
                                    <label class="small text-muted align-self-center" for="periodo-boletim-{{ $matricula->id }}">Trimestre do boletim:</label>
                                    <select id="periodo-boletim-{{ $matricula->id }}" name="periodo" class="form-select form-select-sm w-auto">
                                        @foreach (['1_trimestre' => '1.º trimestre', '2_trimestre' => '2.º trimestre', '3_trimestre' => '3.º trimestre'] as $periodo => $rotulo)
                                            <option value="{{ $periodo }}">{{ $rotulo }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm btn-outline-success" type="submit">Emitir boletim</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Não foram encontradas matrículas para esta pesquisa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($matriculas->hasPages())
            <div class="card-footer">{{ $matriculas->links() }}</div>
        @endif
    </div>
</x-app-layout>
