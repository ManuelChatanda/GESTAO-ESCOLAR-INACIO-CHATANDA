<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Nova Disciplina</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('disciplinas.index') }}" class="btn btn-secondary">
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

    @if (session('ultima_disciplina'))
        <div class="alert alert-info">
            <strong>📌 Última disciplina criada:</strong>
            {{ session('ultima_disciplina')->nome }} ({{ session('ultima_disciplina')->codigo }})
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
            <form method="POST" action="{{ route('disciplinas.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-8">
                        <label class="form-label">Nome da Disciplina <span class="text-danger">*</span></label>
                        <input type="text" name="nome" value="{{ old('nome') }}"
                               class="form-control" placeholder="Ex: Matemática" required autofocus>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo" value="{{ old('codigo') }}"
                               class="form-control" placeholder="Ex: MAT" maxlength="10" required>
                        <small class="text-muted">Máx. 10 caracteres</small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Classe <span class="text-danger">*</span></label>
                        <select name="classe_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($classes as $classe)
                                <option value="{{ $classe->id }}" @selected(old('classe_id') == $classe->id)>
                                    {{ $classe->nome }}
                                    @if($classe->nivelEnsino) ({{ $classe->nivelEnsino->nome }}) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Curso <small class="text-muted">(opcional)</small></label>
                        <select name="curso_id" class="form-select">
                            <option value="">-- Comum a todos os cursos --</option>
                            @foreach ($cursos as $curso)
                                <option value="{{ $curso->id }}" @selected(old('curso_id') == $curso->id)>
                                    {{ $curso->nome }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">
                            Deixa vazio se a disciplina é <strong>comum</strong> a todas as turmas da classe.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label for="tem_exame" class="form-label">Exame Nacional</label>
                        <select id="tem_exame" name="tem_exame" class="form-select">
                            <option value="">Automático (conforme o regulamento)</option>
                            <option value="1" @selected(old('tem_exame') === '1')>Sim — MFED com nota de exame</option>
                            <option value="0" @selected(old('tem_exame') === '0')>Não — média dos três trimestres</option>
                        </select>
                        <small class="text-muted">Só conta na 6.ª, 9.ª e 12.ª Classes.</small>
                    </div>

                </div>

                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle"></i>
                    <strong>Como funciona:</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>Curso vazio</strong> → disciplina comum a todas as turmas da classe.</li>
                        <li><strong>Curso preenchido</strong> → disciplina só aparece nas turmas desse curso (só II Ciclo).</li>
                    </ul>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Criar Disciplina
                    </button>
                    <a href="{{ route('disciplinas.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>