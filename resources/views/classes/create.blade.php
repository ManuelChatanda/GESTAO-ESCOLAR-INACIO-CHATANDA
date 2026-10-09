<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Nova Classe</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('classes.index') }}" class="btn btn-secondary">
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

    @if (session('ultima_classe'))
        <div class="alert alert-info">
            <strong>📌 Última classe criada:</strong>
            {{ session('ultima_classe')->nome }} (ordem {{ session('ultima_classe')->ordem }})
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
            <form method="POST" action="{{ route('classes.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nome da Classe <span class="text-danger">*</span></label>
                        <input type="text" name="nome" value="{{ old('nome') }}"
                               class="form-control" placeholder="Ex: 7ª Classe" required autofocus>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Ordem <span class="text-danger">*</span></label>
                        <input type="number" name="ordem" value="{{ old('ordem', 1) }}"
                               class="form-control" min="1" max="20" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Nível de Ensino <span class="text-danger">*</span></label>
                        <select name="nivel_ensino_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($niveis as $n)
                                <option value="{{ $n->id }}" @selected(old('nivel_ensino_id') == $n->id)>
                                    {{ $n->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                </div>

                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle"></i>
                    <strong>Exemplos comuns:</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>1ª a 6ª Classe</strong> → Ensino Primário</li>
                        <li><strong>7ª a 9ª Classe</strong> → I Ciclo</li>
                        <li><strong>10ª a 13ª Classe</strong> → II Ciclo</li>
                    </ul>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Criar Classe
                    </button>
                    <a href="{{ route('classes.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>