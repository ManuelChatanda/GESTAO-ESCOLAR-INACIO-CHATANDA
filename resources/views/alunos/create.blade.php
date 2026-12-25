<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Cadastrar Aluno</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.index') }}" class="btn btn-secondary">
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
            <form method="POST" action="{{ route('alunos.store') }}">
                @csrf
                <div class="row g-3">
                    
                    {{-- Nome --}}
                    <div class="col-12">
                        <label class="form-label">Nome Completo <span class="text-danger">*</span></label>
                        <input type="text" name="nome_completo" value="{{ old('nome_completo') }}" class="form-control" required autofocus>
                    </div>

                    {{-- Data e Sexo --}}
                    <div class="col-md-4">
                        <label class="form-label">Data de Nascimento <span class="text-danger">*</span></label>
                        <input type="date" name="data_nascimento" value="{{ old('data_nascimento') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Sexo <span class="text-danger">*</span></label>
                        <select name="sexo" class="form-select" required>
                            <option value="">Selecione</option>
                            <option value="M" @selected(old('sexo') === 'M')>Masculino</option>
                            <option value="F" @selected(old('sexo') === 'F')>Feminino</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tipo de Aluno <span class="text-danger">*</span></label>
                        <select name="tipo_aluno" class="form-select" required>
                            <option value="novo" @selected(old('tipo_aluno', 'novo') === 'novo')>🆕 Novo</option>
                            <option value="antigo" @selected(old('tipo_aluno') === 'antigo')>🔄 Antigo</option>
                            <option value="transferido" @selected(old('tipo_aluno') === 'transferido')>🔁 Transferido</option>
                            <option value="concluinte" @selected(old('tipo_aluno') === 'concluinte')>🎓 Concluinte</option>
                        </select>
                    </div>

                    {{-- Pai e Mãe --}}
                    <div class="col-md-6">
                        <label class="form-label">Nome do Pai</label>
                        <input type="text" name="nome_pai" value="{{ old('nome_pai') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nome da Mãe</label>
                        <input type="text" name="nome_mae" value="{{ old('nome_mae') }}" class="form-control">
                    </div>

                    {{-- BI --}}
                    <div class="col-md-4">
                        <label class="form-label">Nº do BI <span class="text-danger">*</span></label>
                        <input type="text" name="numero_bi" value="{{ old('numero_bi') }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Naturalidade</label>
                        <input type="text" name="naturalidade" value="{{ old('naturalidade') }}" class="form-control" placeholder="Ex: Luanda">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Província</label>
                        <input type="text" name="provincia" value="{{ old('provincia') }}" class="form-control" placeholder="Ex: Luanda">
                    </div>

                    {{-- Nacionalidade e identificador nacional --}}
                    <div class="col-md-6">
                        <label class="form-label" for="nacionalidade">Nacionalidade</label>
                        <input type="text" name="nacionalidade" id="nacionalidade" value="{{ old('nacionalidade') }}" class="form-control" maxlength="60" list="nacionalidades" placeholder="Ex: Angolana">
                        <datalist id="nacionalidades"><option value="Angolana"><option value="Brasileira"><option value="Cabo-verdiana"><option value="Congolesa"><option value="Moçambicana"><option value="Namibiana"><option value="Portuguesa"><option value="Santomense"><option value="Zambiana"></datalist>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="identificador_unico">Identificador Único do Aluno</label>
                        <input type="text" name="identificador_unico" id="identificador_unico" value="{{ old('identificador_unico') }}" class="form-control" maxlength="40">
                        <div class="form-text">Código dado pela plataforma do Ministério da Educação. Se ainda não o tiver, deixe em branco.</div>
                    </div>

                    {{-- Datas do BI --}}
                    <div class="col-md-6">
                        <label class="form-label">Data de Emissão do BI</label>
                        <input type="date" name="data_emissao_bi" value="{{ old('data_emissao_bi') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Data de Validade do BI</label>
                        <input type="date" name="data_validade_bi" value="{{ old('data_validade_bi') }}" class="form-control">
                    </div>

                    {{-- Morada --}}
                    <div class="col-12">
                        <label class="form-label">Morada</label>
                        <input type="text" name="morada" value="{{ old('morada') }}" class="form-control">
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar e Continuar
                    </button>
                    <a href="{{ route('alunos.index') }}" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>