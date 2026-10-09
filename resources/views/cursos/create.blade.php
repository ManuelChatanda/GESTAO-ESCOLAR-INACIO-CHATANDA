<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Novo Curso</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('cursos.index') }}" class="btn btn-secondary">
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

    @if (session('ultimo_curso'))
        <div class="alert alert-info">
            <strong>📌 Último curso criado:</strong>
            {{ session('ultimo_curso')->nome }} ({{ session('ultimo_curso')->codigo }})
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
            <form method="POST" action="{{ route('cursos.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-8">
                        <label class="form-label">Nome do Curso <span class="text-danger">*</span></label>
                        <input type="text" name="nome" value="{{ old('nome') }}"
                               class="form-control" placeholder="Ex: Informática" required autofocus>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo" value="{{ old('codigo') }}"
                               class="form-control" placeholder="Ex: INF" maxlength="10" required>
                        <small class="text-muted">Máx. 10 caracteres</small>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Descrição</label>
                        <textarea name="descricao" rows="3" class="form-control"
                                  placeholder="Breve descrição do curso (opcional)">{{ old('descricao') }}</textarea>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="ativo" value="1" id="ativo"
                                   class="form-check-input" @checked(old('ativo', true))>
                            <label class="form-check-label" for="ativo">
                                Curso ativo
                            </label>
                        </div>
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Criar Curso
                    </button>
                    <a href="{{ route('cursos.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>