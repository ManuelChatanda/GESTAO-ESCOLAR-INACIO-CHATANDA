<x-app-layout>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h2 class="fs-4 mb-1">Relatório de assiduidade</h2>
            <p class="text-muted mb-0">Consulte presenças, faltas justificadas, faltas e atrasos por aluno.</p>
        </div>
        <a class="btn btn-outline-success" href="{{ route('presencas.relatorio.csv', request()->query()) }}"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar CSV</a>
    </div>
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>@endif

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('presencas.relatorio') }}" class="row g-3 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label" for="turma_id">Turma</label>
                    <select class="form-select" id="turma_id" name="turma_id">
                        <option value="">Todas as turmas autorizadas</option>
                        @foreach ($turmas as $turma)
                            <option value="{{ $turma->id }}" @selected(($filtros['turma_id'] ?? '') == $turma->id)>{{ $turma->nome }} — {{ $turma->classe->nome ?? '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label" for="disciplina_id">Disciplina</label>
                    <select class="form-select" id="disciplina_id" name="disciplina_id">
                        <option value="">Todas as disciplinas autorizadas</option>
                        @foreach ($disciplinas as $disciplina)
                            <option value="{{ $disciplina->id }}" @selected(($filtros['disciplina_id'] ?? '') == $disciplina->id)>{{ $disciplina->nome }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="data_inicio">De</label>
                    <input type="date" class="form-control" id="data_inicio" name="data_inicio" value="{{ $filtros['data_inicio'] }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="data_fim">Até</label>
                    <input type="date" class="form-control" id="data_fim" name="data_fim" value="{{ $filtros['data_fim'] }}">
                </div>
                <div class="col-lg-2 col-md-4">
                    <label class="form-label" for="estado">Estado</label>
                    <select class="form-select" id="estado" name="estado">
                        <option value="">Todos</option>
                        <option value="presente" @selected(($filtros['estado'] ?? '') === 'presente')>Presente</option>
                        <option value="falta" @selected(($filtros['estado'] ?? '') === 'falta')>Falta</option>
                        <option value="falta_justificada" @selected(($filtros['estado'] ?? '') === 'falta_justificada')>Falta justificada</option>
                        <option value="atraso" @selected(($filtros['estado'] ?? '') === 'atraso')>Atraso</option>
                    </select>
                </div>
                <div class="col-12"><button class="btn btn-primary">Consultar</button></div>
            </form>
        </div>
    </div>

    <div class="small text-muted mb-2">{{ $totalRegistos }} registo(s) de assiduidade dos alunos listados. O filtro de estado selecciona alunos com essa ocorrência; a percentagem considera todas as chamadas no período. Atrasos contam como presença.</div>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Aluno</th><th>Turma</th><th>Disciplina(s)</th><th>Aulas</th><th>Presenças</th><th>Faltas</th><th>Justificadas</th><th>Atrasos</th><th>Assiduidade</th></tr></thead>
                <tbody>
                    @forelse ($resumo as $linha)
                        <tr>
                            <td>{{ $linha['aluno'] }}</td><td>{{ $linha['turma'] }}</td><td>{{ $linha['disciplina'] }}</td>
                            <td>{{ $linha['total'] }}</td><td>{{ $linha['presente'] }}</td><td>{{ $linha['falta'] }}</td>
                            <td>{{ $linha['falta_justificada'] }}</td><td>{{ $linha['atraso'] }}</td>
                            <td><strong>{{ number_format($linha['percentagem'], 1, ',', '.') }}%</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Não há registos de assiduidade para os filtros escolhidos.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
