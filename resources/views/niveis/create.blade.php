<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Novo Nível de Ensino</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('niveis.index') }}" class="btn btn-secondary">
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

    @if (session('ultimo_nivel'))
        <div class="alert alert-info">
            <strong>📌 Último nível criado:</strong>
            {{ session('ultimo_nivel')->nome }} (ordem {{ session('ultimo_nivel')->ordem }})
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
            <form method="POST" action="{{ route('niveis.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-8">
                        <label class="form-label">Nome do Nível <span class="text-danger">*</span></label>
                        <input type="text" name="nome" value="{{ old('nome') }}"
                               class="form-control" placeholder="Ex: Ensino Primário" required autofocus>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Ordem <span class="text-danger">*</span></label>
                        <input type="number" name="ordem" value="{{ old('ordem', 1) }}"
                               class="form-control" min="1" max="20" required>
                        <small class="text-muted">Ordem de apresentação</small>
                    </div>

                </div>

                <div class="alert alert-info mt-4 mb-0">
                    <i class="bi bi-info-circle"></i>
                    <strong>Exemplos comuns:</strong>
                    <ul class="mb-0 mt-2">
                        <li><strong>1</strong> — Ensino Primário (1ª-6ª)</li>
                        <li><strong>2</strong> — I Ciclo (7ª-9ª)</li>
                        <li><strong>3</strong> — II Ciclo (10ª-13ª)</li>
                    </ul>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Criar Nível
                    </button>
                    <a href="{{ route('niveis.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>