<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Novo Ano Lectivo</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('ano_lectivos.index') }}" class="btn btn-secondary">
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

    @if (session('ultimo_ano'))
        <div class="alert alert-info">
            <strong>📌 Último ano criado:</strong>
            {{ session('ultimo_ano')->designacao }}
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
            <form method="POST" action="{{ route('ano_lectivos.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Designação <span class="text-danger">*</span></label>
                        <input type="text" name="designacao" value="{{ old('designacao') }}"
                               class="form-control" placeholder="Ex: 2025/2026" required autofocus>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Data de Início <span class="text-danger">*</span></label>
                        <input type="date" name="data_inicio"
                               value="{{ old('data_inicio', date('Y') . '-09-01') }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Data de Fim <span class="text-danger">*</span></label>
                        <input type="date" name="data_fim"
                               value="{{ old('data_fim', (date('Y') + 1) . '-07-31') }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label for="inicio_2_trimestre" class="form-label">Início do 2.º Trimestre</label>
                        <input type="date" id="inicio_2_trimestre" name="inicio_2_trimestre"
                               value="{{ old('inicio_2_trimestre') }}"
                               class="form-control">
                        <small class="text-muted">Usado para contar as faltas.</small>
                    </div>

                    <div class="col-md-4">
                        <label for="inicio_3_trimestre" class="form-label">Início do 3.º Trimestre</label>
                        <input type="date" id="inicio_3_trimestre" name="inicio_3_trimestre"
                               value="{{ old('inicio_3_trimestre') }}"
                               class="form-control">
                        <small class="text-muted">Usado para contar as faltas.</small>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="ativo" value="1" id="ativo"
                                   class="form-check-input" @checked(old('ativo', false))>
                            <label class="form-check-label" for="ativo">
                                Marcar como <strong>ano lectivo ativo</strong>
                            </label>
                            <br>
                            <small class="text-muted">
                                Ao ativar este ano, o ano atualmente ativo fica inativo automaticamente.
                            </small>
                        </div>
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Criar Ano Lectivo
                    </button>
                    <a href="{{ route('ano_lectivos.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>