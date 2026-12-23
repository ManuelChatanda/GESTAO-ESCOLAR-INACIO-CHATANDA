<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Editar Ano Lectivo: {{ $anoLectivo->designacao }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('ano_lectivos.index') }}" class="btn btn-secondary">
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
            <form method="POST" action="{{ route('ano_lectivos.update', $anoLectivo) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Designação <span class="text-danger">*</span></label>
                        <input type="text" name="designacao"
                               value="{{ old('designacao', $anoLectivo->designacao) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Data de Início <span class="text-danger">*</span></label>
                        <input type="date" name="data_inicio"
                               value="{{ old('data_inicio', $anoLectivo->data_inicio?->format('Y-m-d')) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Data de Fim <span class="text-danger">*</span></label>
                        <input type="date" name="data_fim"
                               value="{{ old('data_fim', $anoLectivo->data_fim?->format('Y-m-d')) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-4">
                        <label for="inicio_2_trimestre" class="form-label">Início do 2.º Trimestre</label>
                        <input type="date" id="inicio_2_trimestre" name="inicio_2_trimestre"
                               value="{{ old('inicio_2_trimestre', $anoLectivo->inicio_2_trimestre?->format('Y-m-d')) }}"
                               class="form-control">
                        <small class="text-muted">Usado para contar as faltas.</small>
                    </div>

                    <div class="col-md-4">
                        <label for="inicio_3_trimestre" class="form-label">Início do 3.º Trimestre</label>
                        <input type="date" id="inicio_3_trimestre" name="inicio_3_trimestre"
                               value="{{ old('inicio_3_trimestre', $anoLectivo->inicio_3_trimestre?->format('Y-m-d')) }}"
                               class="form-control">
                        <small class="text-muted">Usado para contar as faltas.</small>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input type="checkbox" name="ativo" value="1" id="ativo"
                                   class="form-check-input" @checked(old('ativo', $anoLectivo->ativo))>
                            <label class="form-check-label" for="ativo">
                                Ano lectivo <strong>ativo</strong>
                            </label>
                        </div>
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Alterações
                    </button>
                    <a href="{{ route('ano_lectivos.index') }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>