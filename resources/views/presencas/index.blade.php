<x-app-layout>
    <div class="mb-3">
        <h2 class="fs-4 mb-1">Chamada / Assiduidade</h2>
        <p class="text-muted mb-0">Regista a presença dos alunos por turma, disciplina e data.</p>
        <a href="{{ route('presencas.relatorio') }}" class="btn btn-sm btn-outline-primary mt-2">
            <i class="bi bi-graph-up me-1"></i>Consultar relatório de assiduidade
        </a>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="alert alert-info">
        A chamada fica guardada para consulta. As faltas não alteram automaticamente a aprovação ou reprovação do aluno.
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('presencas.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="turma_id" class="form-label">Turma</label>
                        <select id="turma_id" name="turma_id" class="form-select" required>
                            <option value="">Seleciona a turma</option>
                            @foreach ($turmas as $item)
                                <option value="{{ $item->id }}" @selected(request('turma_id') == $item->id)>
                                    {{ $item->nome }} — {{ $item->classe->nome ?? 'Sem classe' }}
                                    ({{ $item->anoLectivo->designacao ?? 'Sem ano lectivo' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if ($turma)
                        <div class="col-md-3">
                            <label for="disciplina_id" class="form-label">Disciplina</label>
                            <select id="disciplina_id" name="disciplina_id" class="form-select" required>
                                <option value="">Seleciona a disciplina</option>
                                @foreach ($disciplinas as $disciplina)
                                    <option value="{{ $disciplina->id }}" @selected(request('disciplina_id') == $disciplina->id)>
                                        {{ $disciplina->nome }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-md-3">
                        <label for="data" class="form-label">Data da aula</label>
                        <input id="data" type="date" name="data" value="{{ $data }}"
                               max="{{ now()->toDateString() }}" class="form-control" required>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100" type="submit">Abrir chamada</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if ($turma && request()->filled('disciplina_id'))
        <form method="POST" action="{{ route('presencas.store') }}">
            @csrf
            <input type="hidden" name="turma_id" value="{{ $turma->id }}">
            <input type="hidden" name="disciplina_id" value="{{ request('disciplina_id') }}">
            <input type="hidden" name="data" value="{{ $data }}">
            <div class="card">
                <div class="card-header">
                    {{ $turma->nome }} — {{ $turma->classe->nome ?? '' }} — {{ \Carbon\Carbon::parse($data)->format('d/m/Y') }}
                </div>
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr><th>Aluno</th><th style="width: 220px">Estado</th><th>Observação / justificação</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($matriculas as $matricula)
                                <tr>
                                    <td>{{ $matricula->aluno->nome_completo }}</td>
                                    <td>
                                        <select name="presencas[{{ $matricula->id }}]" class="form-select" required>
                                            @foreach ([
                                                'presente' => 'Presente',
                                                'falta' => 'Falta',
                                                'falta_justificada' => 'Falta justificada',
                                                'atraso' => 'Atraso',
                                            ] as $estado => $rotulo)
                                                <option value="{{ $estado }}"
                                                    @selected(old("presencas.{$matricula->id}", $presencas->get($matricula->id)?->estado ?? 'presente') === $estado)>
                                                    {{ $rotulo }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="observacoes[{{ $matricula->id }}]" class="form-control"
                                               maxlength="500" placeholder="Opcional"
                                               value="{{ old("observacoes.{$matricula->id}", $presencas->get($matricula->id)?->observacao) }}">
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted">Não há alunos activos nesta turma.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($matriculas->isNotEmpty())
                    <div class="card-footer text-end">
                        <button type="submit" class="btn btn-primary">Guardar chamada</button>
                    </div>
                @endif
            </div>
        </form>
    @endif
</x-app-layout>
