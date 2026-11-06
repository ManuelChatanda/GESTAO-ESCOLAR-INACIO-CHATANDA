<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Editar Classe: {{ $classe->nome }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('classes.index') }}" class="btn btn-secondary">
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
            <form method="POST" action="{{ route('classes.update', $classe) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nome da Classe <span class="text-danger">*</span></label>
                        <input type="text" name="nome"
                               value="{{ old('nome', $classe->nome) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Ordem da classe <span class="text-danger">*</span></label>
                        <input type="number" name="ordem"
                               value="{{ old('ordem', $classe->ordem) }}"
                               class="form-control" min="1" max="20" required>
                        <div class="form-text">Use a numeração sequencial: 1.ª Classe = 1, 2.ª = 2, 7.ª = 7. O sistema usa esta ordem para localizar a classe seguinte.</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Nível de Ensino <span class="text-danger">*</span></label>
                        <select name="nivel_ensino_id" class="form-select" required>
                            @foreach ($niveis as $n)
                                <option value="{{ $n->id }}"
                                    @selected(old('nivel_ensino_id', $classe->nivel_ensino_id) == $n->id)>
                                    {{ $n->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Alterações
                    </button>
                    <a href="{{ route('classes.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>