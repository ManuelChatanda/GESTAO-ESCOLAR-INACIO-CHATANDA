<x-app-layout>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h2 class="fs-4 mb-1">Gestão de horários</h2>
            <p class="text-muted mb-0">Organize aulas da semana e evite conflitos de turma, professor ou sala.</p>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>
    @endif

    @if ($podeGerir)
        <div class="card mb-4">
            <div class="card-header"><strong>Adicionar aula ao horário semanal</strong></div>
            <div class="card-body">
                <form method="POST" action="{{ route('horarios.store') }}" class="row g-3">
                    @csrf
                    <div class="col-lg-3 col-md-6">
                        <label for="turma_id" class="form-label">Turma</label>
                        <select id="turma_id" name="turma_id" class="form-select" required>
                            <option value="">Seleccionar turma</option>
                            @foreach ($turmas as $turma)
                                <option value="{{ $turma->id }}" @selected(old('turma_id') == $turma->id)>
                                    {{ $turma->nome }} — {{ $turma->classe->nome ?? '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <label for="disciplina_id" class="form-label">Disciplina</label>
                        <select id="disciplina_id" name="disciplina_id" class="form-select" required disabled>
                            <option value="">Escolha primeiro a turma</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label for="user_id" class="form-label">Professor</label>
                        <select id="user_id" name="user_id" class="form-select" required>
                            <option value="">Seleccionar</option>
                            @foreach ($professores as $professor)
                                <option value="{{ $professor->id }}" @selected(old('user_id') == $professor->id)>{{ $professor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label for="sala_id" class="form-label">Sala</label>
                        <select id="sala_id" name="sala_id" class="form-select" required>
                            <option value="">Seleccionar</option>
                            @foreach ($salas as $sala)
                                <option value="{{ $sala->id }}" @selected(old('sala_id') == $sala->id)>{{ $sala->codigo }} ({{ $sala->capacidade }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-6">
                        <label for="dia_semana" class="form-label">Dia da semana</label>
                        <select id="dia_semana" name="dia_semana" class="form-select" required>
                            @foreach ($dias as $numero => $dia)
                                <option value="{{ $numero }}" @selected(old('dia_semana') == $numero)>{{ $dia }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="hora_inicio" class="form-label">Hora de início</label>
                        <input id="hora_inicio" name="hora_inicio" type="time" class="form-control" value="{{ old('hora_inicio') }}" required>
                    </div>
                    <div class="col-md-3">
                        <label for="hora_fim" class="form-label">Hora de fim</label>
                        <input id="hora_fim" name="hora_fim" type="time" class="form-control" value="{{ old('hora_fim') }}" required>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg me-1"></i>Adicionar aula</button>
                    </div>
                </form>
                <div id="horarios-disciplinas-erro" class="text-danger small mt-2" role="status"></div>
            </div>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('horarios.index') }}" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label" for="filtro_turma">Filtrar por turma</label>
                    <select id="filtro_turma" name="turma_id" class="form-select">
                        <option value="">Todas as turmas autorizadas</option>
                        @foreach ($turmas as $turma)
                            <option value="{{ $turma->id }}" @selected(request('turma_id') == $turma->id)>{{ $turma->nome }} — {{ $turma->classe->nome ?? '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filtrar</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Dia</th><th>Hora</th><th>Turma / Disciplina</th><th>Professor</th><th>Sala</th>@if ($podeGerir)<th class="text-end">Acção</th>@endif</tr></thead>
                <tbody>
                    @forelse ($horarios as $horario)
                        <tr>
                            <td>{{ $dias[$horario->dia_semana] ?? '—' }}</td>
                            <td class="text-nowrap">{{ substr($horario->hora_inicio, 0, 5) }}–{{ substr($horario->hora_fim, 0, 5) }}</td>
                            <td><strong>{{ $horario->turma->nome }}</strong><br><span class="text-muted small">{{ $horario->disciplina->nome }}</span></td>
                            <td>{{ $horario->professor->name }}</td>
                            <td>{{ $horario->sala->codigo }}</td>
                            @if ($podeGerir)
                                <td class="text-end">
                                    <form method="POST" action="{{ route('horarios.destroy', $horario) }}" onsubmit="return confirm('Remover esta aula do horário?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Remover</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $podeGerir ? 6 : 5 }}" class="text-center text-muted py-4">Ainda não há aulas registadas para este filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($podeGerir)
        <script>
            (() => {
                const turma = document.getElementById('turma_id');
                const disciplina = document.getElementById('disciplina_id');
                const erro = document.getElementById('horarios-disciplinas-erro');
                if (!turma || !disciplina) return;

                turma.addEventListener('change', async () => {
                    disciplina.innerHTML = '<option value="">A carregar disciplinas…</option>';
                    disciplina.disabled = true;
                    erro.textContent = '';
                    if (!turma.value) {
                        disciplina.innerHTML = '<option value="">Escolha primeiro a turma</option>';
                        return;
                    }

                    try {
                        const resposta = await fetch(`/horarios/turmas/${encodeURIComponent(turma.value)}/disciplinas`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (!resposta.ok) throw new Error('Não foi possível carregar as disciplinas desta turma.');
                        const disciplinas = await resposta.json();
                        disciplina.innerHTML = '<option value="">Seleccionar disciplina</option>';
                        disciplinas.forEach((item) => {
                            const opcao = document.createElement('option');
                            opcao.value = item.id;
                            opcao.textContent = item.nome;
                            disciplina.appendChild(opcao);
                        });
                        disciplina.disabled = false;
                        if (disciplinas.length === 0) erro.textContent = 'Esta turma ainda não tem disciplinas/professores atribuídos.';
                    } catch (falha) {
                        disciplina.innerHTML = '<option value="">Erro ao carregar</option>';
                        erro.textContent = falha.message;
                    }
                });

                if (turma.value) turma.dispatchEvent(new Event('change'));
            })();
        </script>
    @endif
</x-app-layout>
