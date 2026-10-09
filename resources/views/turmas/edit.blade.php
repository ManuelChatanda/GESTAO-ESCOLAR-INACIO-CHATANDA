<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Editar Turma: {{ $turma->nome }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('turmas.show', $turma) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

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
            <form method="POST" action="{{ route('turmas.update', $turma) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nome da Turma <span class="text-danger">*</span></label>
                        <input type="text" name="nome"
                               value="{{ old('nome', $turma->nome) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Classe <span class="text-danger">*</span></label>
                        <select name="classe_id" id="classe_id" class="form-select" required>
                            @foreach ($classes as $classe)
                                <option value="{{ $classe->id }}"
                                        data-nivel="{{ $classe->nivelEnsino->nome ?? '' }}"
                                        @selected(old('classe_id', $turma->classe_id) == $classe->id)>
                                    {{ $classe->nome }}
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
                                <option value="{{ $curso->id }}"
                                    @selected(old('curso_id', $turma->curso_id) == $curso->id)>
                                    {{ $curso->nome }} ({{ $curso->codigo }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ano Lectivo <span class="text-danger">*</span></label>
                        <select name="ano_lectivo_id" class="form-select" required>
                            @foreach ($anosLectivos as $ano)
                                <option value="{{ $ano->id }}"
                                    @selected(old('ano_lectivo_id', $turma->ano_lectivo_id) == $ano->id)>
                                    {{ $ano->designacao }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Capacidade Máxima <span class="text-danger">*</span></label>
                        <input type="number" name="capacidade_maxima"
                               value="{{ old('capacidade_maxima', $turma->capacidade_maxima) }}"
                               class="form-control" min="1" max="100" required>
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Alterações
                    </button>
                    <a href="{{ route('turmas.show', $turma) }}" class="btn btn-secondary">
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

            function verificarNivel() {
                const opt = classeSelect.options[classeSelect.selectedIndex];
                const nivel = (opt.getAttribute('data-nivel') || '').toLowerCase();

                if (nivel.includes('ii ciclo') || nivel.includes('ii')) {
                    divCurso.style.display = 'block';
                } else {
                    divCurso.style.display = 'none';
                }
            }

            classeSelect.addEventListener('change', verificarNivel);
            verificarNivel(); // Executar ao carregar (para pré-selecionar se for edição)
        });
    </script>
</x-app-layout>