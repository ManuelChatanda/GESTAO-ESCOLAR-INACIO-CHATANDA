<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Nova Turma</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('turmas.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Ver Lista
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <strong>{{ session('sucesso') }}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('ultima_turma'))
        <div class="alert alert-info">
            <strong>📌 Última turma criada:</strong>
            {{ session('ultima_turma')->nome }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Corrige os seguintes erros:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('turmas.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nome da Turma <span class="text-danger">*</span></label>
                        <input type="text" name="nome" value="{{ old('nome') }}"
                               class="form-control" placeholder="Ex: 7ª A" required autofocus>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Classe <span class="text-danger">*</span></label>
                        <select name="classe_id" id="classe_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($classes as $classe)
                                <option value="{{ $classe->id }}"
                                        data-nivel="{{ $classe->nivelEnsino->nome ?? '' }}"
                                        @selected(old('classe_id') == $classe->id)>
                                    {{ $classe->nome }}
                                    @if($classe->nivelEnsino) ({{ $classe->nivelEnsino->nome }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Curso: só aparece se a classe for do II Ciclo --}}
                    <div class="col-md-6" id="div-curso" style="display: none;">
                        <label class="form-label">Curso <small class="text-muted">(opcional)</small></label>
                        <select name="curso_id" id="curso_id" class="form-select">
                            <option value="">-- Selecione o curso --</option>
                            @foreach ($cursos as $curso)
                                <option value="{{ $curso->id }}" @selected(old('curso_id') == $curso->id)>
                                    {{ $curso->nome }} ({{ $curso->codigo }})
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Só aplicável ao II Ciclo (10ª a 13ª)</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ano Lectivo <span class="text-danger">*</span></label>
                        <select name="ano_lectivo_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($anosLectivos as $ano)
                                <option value="{{ $ano->id }}" @selected(old('ano_lectivo_id') == $ano->id)>
                                    {{ $ano->designacao }} @if($ano->ativo) (ativo) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Capacidade Máxima <span class="text-danger">*</span></label>
                        <input type="number" name="capacidade_maxima"
                               value="{{ old('capacidade_maxima', 40) }}"
                               class="form-control" min="1" max="100" required>
                        <small class="text-muted">Número máximo de alunos</small>
                    </div>

                </div>

                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle"></i>
                    <strong>Nota:</strong> O campo <strong>Curso</strong> só aparece para classes do <strong>II Ciclo</strong> (10ª a 13ª).
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Criar Turma
                    </button>
                    <a href="{{ route('turmas.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>

    {{-- JavaScript: mostrar/esconder o campo Curso --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const classeSelect = document.getElementById('classe_id');
            const divCurso = document.getElementById('div-curso');
            const cursoSelect = document.getElementById('curso_id');

            function verificarNivel() {
                const opt = classeSelect.options[classeSelect.selectedIndex];
                const nivel = (opt.getAttribute('data-nivel') || '').toLowerCase();

                // Mostrar se for "II Ciclo" ou contém "ii"
                if (nivel.includes('ii ciclo') || nivel.includes('ii')) {
                    divCurso.style.display = 'block';
                } else {
                    divCurso.style.display = 'none';
                    cursoSelect.value = '';
                }
            }

            classeSelect.addEventListener('change', verificarNivel);
            verificarNivel(); // Executar ao carregar
        });
    </script>
</x-app-layout>