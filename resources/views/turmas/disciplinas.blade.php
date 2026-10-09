<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Gerir Disciplinas — {{ $turma->nome }}</h2>
            <p class="text-muted mb-0">
                <strong>Classe:</strong> {{ $turma->classe->nome ?? '—' }}
                @if($turma->curso)
                    | <strong>Curso:</strong> {{ $turma->curso->nome }}
                @endif
                | <strong>Nível:</strong> {{ $nivel }}
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('turmas.show', $turma) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar à Turma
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

    @if ($disciplinas->isEmpty())
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            Não existem disciplinas registadas para a <strong>{{ $turma->classe->nome ?? 'classe' }}</strong>
            @if($turma->curso) e curso <strong>{{ $turma->curso->nome }}</strong> @endif.
            <br>
            Vai a <a href="{{ route('disciplinas.index') }}">Disciplinas</a> e cria as disciplinas primeiro.
        </div>
    @else
        <form method="POST" action="{{ route('turmas.disciplinas.guardar', $turma) }}">
            @csrf

            @if ($isPrimario)
                <div class="card mb-3 border-primary">
                    <div class="card-body">
                        <h5 class="mb-2">
                            <i class="bi bi-lightning-charge-fill text-warning"></i>
                            Atalho: aplicar o mesmo professor a todas
                        </h5>
                        <p class="text-muted small mb-2">
                            No Ensino Primário, normalmente <strong>1 professor ensina todas as disciplinas</strong>.
                            Escolhe o professor titular e clica em "Aplicar".
                        </p>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label small mb-1">Professor Titular</label>
                                <select id="professor_titular" class="form-select">
                                    <option value="">-- Selecione --</option>
                                    @foreach ($professores as $prof)
                                        <option value="{{ $prof->id }}">{{ $prof->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="button" class="btn btn-primary w-100"
                                        onclick="aplicarTodos()">
                                    <i class="bi bi-check-lg"></i> Aplicar a todas
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-book"></i> Disciplinas da Turma</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 20%">Código</th>
                                    <th style="width: 40%">Disciplina</th>
                                    <th style="width: 40%">Professor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($disciplinas as $disciplina)
                                    <tr>
                                        <td>
                                            <span class="badge text-bg-secondary">{{ $disciplina->codigo }}</span>
                                            @if ($disciplina->curso_id)
                                                <span class="badge text-bg-info ms-1">Específica</span>
                                            @endif
                                        </td>
                                        <td>
                                            <strong>{{ $disciplina->nome }}</strong>
                                        </td>
                                        <td>
                                            <select name="professores[{{ $disciplina->id }}]"
                                                    class="form-select form-select-sm professor-dropdown">
                                                <option value="">-- Sem professor atribuído --</option>
                                                @foreach ($professores as $prof)
                                                    <option value="{{ $prof->id }}"
                                                        @selected(($associacoes[$disciplina->id] ?? null) == $prof->id)>
                                                        {{ $prof->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Associações
                    </button>
                    <a href="{{ route('turmas.show', $turma) }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>
            </div>
        </form>

        @if ($isPrimario)
        <script>
            function aplicarTodos() {
                const titular = document.getElementById('professor_titular').value;
                if (!titular) {
                    alert('Escolhe um professor primeiro.');
                    return;
                }
                document.querySelectorAll('.professor-dropdown').forEach(function (select) {
                    select.value = titular;
                });
            }
        </script>
        @endif
    @endif
</x-app-layout>