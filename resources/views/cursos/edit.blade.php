<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Editar Curso: {{ $curso->nome }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('cursos.show', $curso) }}" class="btn btn-secondary">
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
            <form method="POST" action="{{ route('cursos.update', $curso) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Nome do Curso <span class="text-danger">*</span></label>
                        <input type="text" name="nome" value="{{ old('nome', $curso->nome) }}"
                               class="form-control" maxlength="150" required autofocus>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Código <span class="text-danger">*</span></label>
                        <input type="text" name="codigo" value="{{ old('codigo', $curso->codigo) }}"
                               class="form-control" maxlength="10" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Descrição</label>
                        <textarea name="descricao" rows="3" class="form-control"
                                  maxlength="500">{{ old('descricao', $curso->descricao) }}</textarea>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="ativo" value="1" id="ativo"
                                   class="form-check-input" @checked(old('ativo', $curso->ativo))>
                            <label class="form-check-label" for="ativo">Curso ativo</label>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Alterações
                    </button>
                    <a href="{{ route('cursos.show', $curso) }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>