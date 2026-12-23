<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Editar Disciplina: {{ $disciplina->nome }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('disciplinas.index') }}" class="btn btn-secondary">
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
            <form method="POST" action="{{ route('disciplinas.update', $disciplina) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-md-8">
                        <label class="form-label">Nome da Disciplina <span class="text-danger">*</span></label>
                        <input type="text" name="nome"
                               value="{{ old('nome', $disciplina->nome) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo"
                               value="{{ old('codigo', $disciplina->codigo) }}"
                               class="form-control" maxlength="10" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Classe <span class="text-danger">*</span></label>
                        <select name="classe_id" class="form-select" required>
                            @foreach ($classes as $classe)
                                <option value="{{ $classe->id }}"
                                    @selected(old('classe_id', $disciplina->classe_id) == $classe->id)>
                                    {{ $classe->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Curso <small class="text-muted">(opcional)</small></label>
                        <select name="curso_id" class="form-select">
                            <option value="">-- Comum a todos os cursos --</option>
                            @foreach ($cursos as $curso)
                                <option value="{{ $curso->id }}"
                                    @selected(old('curso_id', $disciplina->curso_id) == $curso->id)>
                                    {{ $curso->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="tem_exame" class="form-label">Exame Nacional</label>
                        <select id="tem_exame" name="tem_exame" class="form-select">
                            <option value="1" @selected((string) old('tem_exame', (int) $disciplina->tem_exame) === '1')>Sim — MFED com nota de exame</option>
                            <option value="0" @selected((string) old('tem_exame', (int) $disciplina->tem_exame) === '0')>Não — média dos três trimestres</option>
                        </select>
                        <small class="text-muted">Só conta na 6.ª, 9.ª e 12.ª Classes.</small>
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Alterações
                    </button>
                    <a href="{{ route('disciplinas.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>