<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Editar Aluno: {{ $aluno->nome_completo }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.show', $aluno) }}" class="btn btn-secondary">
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
            <form method="POST" action="{{ route('alunos.update', $aluno) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-12">
                        <label class="form-label">Nome Completo <span class="text-danger">*</span></label>
                        <input type="text" name="nome_completo"
                               value="{{ old('nome_completo', $aluno->nome_completo) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Data de Nascimento <span class="text-danger">*</span></label>
                        <input type="date" name="data_nascimento"
                               value="{{ old('data_nascimento', $aluno->data_nascimento?->format('Y-m-d')) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Sexo <span class="text-danger">*</span></label>
                        <select name="sexo" class="form-select" required>
                            <option value="M" @selected(old('sexo', $aluno->sexo) === 'M')>Masculino</option>
                            <option value="F" @selected(old('sexo', $aluno->sexo) === 'F')>Feminino</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nº do BI/Cédula <span class="text-danger">*</span></label>
                        <input type="text" name="numero_bi"
                               value="{{ old('numero_bi', $aluno->numero_bi) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Morada</label>
                        <input type="text" name="morada"
                               value="{{ old('morada', $aluno->morada) }}"
                               class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nome do Encarregado <span class="text-danger">*</span></label>
                        <input type="text" name="nome_encarregado"
                               value="{{ old('nome_encarregado', $aluno->nome_encarregado) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Contacto do Encarregado <span class="text-danger">*</span></label>
                        <input type="text" name="contacto_encarregado"
                               value="{{ old('contacto_encarregado', $aluno->contacto_encarregado) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Email do Encarregado</label>
                        <input type="email" name="email_encarregado"
                               value="{{ old('email_encarregado', $aluno->email_encarregado) }}"
                               class="form-control">
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Alterações
                    </button>
                    <a href="{{ route('alunos.show', $aluno) }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>