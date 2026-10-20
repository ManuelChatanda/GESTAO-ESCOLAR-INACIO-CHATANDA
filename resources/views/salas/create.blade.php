<x-app-layout>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="fs-4 mb-0">Nova sala</h2>
        <a href="{{ route('salas.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('salas.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="codigo" class="form-label">Código/número <span class="text-danger">*</span></label>
                        <input id="codigo" name="codigo" value="{{ old('codigo') }}" class="form-control"
                               maxlength="30" placeholder="Ex.: B-03" required autofocus>
                    </div>
                    <div class="col-md-4">
                        <label for="bloco" class="form-label">Bloco/edifício</label>
                        <input id="bloco" name="bloco" value="{{ old('bloco') }}" class="form-control"
                               maxlength="80" placeholder="Ex.: Bloco B">
                    </div>
                    <div class="col-md-4">
                        <label for="capacidade" class="form-label">Capacidade <span class="text-danger">*</span></label>
                        <input id="capacidade" name="capacidade" type="number" value="{{ old('capacidade', 40) }}"
                               class="form-control" min="1" max="500" required>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input type="hidden" name="ativo" value="0">
                            <input id="ativo" name="ativo" type="checkbox" value="1" class="form-check-input"
                                @checked(old('ativo', true))>
                            <label for="ativo" class="form-check-label">Sala ativa e disponível para novas turmas</label>
                        </div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i> Guardar sala
                    </button>
                    <a href="{{ route('salas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>