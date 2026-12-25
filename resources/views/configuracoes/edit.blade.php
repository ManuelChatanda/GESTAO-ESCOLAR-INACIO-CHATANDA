<x-app-layout>
    <div class="school-settings-page">
        <header class="school-settings-heading">
            <div>
                <p class="school-settings-eyebrow"><i class="bi bi-gear"></i> Administração</p>
                <h1>Configuração da escola</h1>
                <p class="text-muted mb-0">Mantenha os dados institucionais actualizados para os documentos e recibos.</p>
            </div>
        </header>

        @if (session('sucesso'))
            <div class="alert alert-success alert-dismissible fade show" role="status">
                <i class="bi bi-check-circle me-1"></i>{{ session('sucesso') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>Verifique os campos indicados:</strong>
                <ul class="mb-0 mt-1">
                    @foreach ($errors->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('configuracoes.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <section class="card school-settings-card mb-4" aria-labelledby="school-identity-heading">
                <div class="card-header">
                    <span class="school-settings-section-icon"><i class="bi bi-building"></i></span>
                    <div>
                        <h2 id="school-identity-heading">Identificação da escola</h2>
                        <p>Dados que identificam a instituição no sistema.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="nome_escola" class="form-label">Nome da escola <span class="text-danger">*</span></label>
                            <input id="nome_escola" type="text" name="nome_escola"
                                   value="{{ old('nome_escola', $config->nome_escola) }}"
                                   class="form-control @error('nome_escola') is-invalid @enderror" maxlength="255" required>
                            @error('nome_escola')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label for="nif" class="form-label">NIF</label>
                            <input id="nif" type="text" name="nif" value="{{ old('nif', $config->nif) }}"
                                   class="form-control @error('nif') is-invalid @enderror" maxlength="50"
                                   placeholder="Número de identificação fiscal">
                            @error('nif')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="telefone" class="form-label">Telefone de contacto</label>
                            <input id="telefone" type="tel" name="telefone" value="{{ old('telefone', $config->telefone) }}"
                                   class="form-control @error('telefone') is-invalid @enderror" maxlength="50"
                                   autocomplete="tel" placeholder="Ex.: +244 9xx xxx xxx">
                            @error('telefone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email institucional</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $config->email) }}"
                                   class="form-control @error('email') is-invalid @enderror" maxlength="255"
                                   autocomplete="email" placeholder="Ex.: secretaria@escola.ao">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="governo_provincial" class="form-label">Governo Provincial (cabeçalho dos documentos)</label>
                            <input id="governo_provincial" type="text" name="governo_provincial" maxlength="255" class="form-control"
                                   value="{{ old('governo_provincial', $config->governo_provincial ?? 'Governo Provincial de Luanda') }}">
                        </div>
                        <div class="col-12">
                            <label for="decreto_criacao" class="form-label">Decreto ou licença que criou a escola</label>
                            <input id="decreto_criacao" type="text" name="decreto_criacao" value="{{ old('decreto_criacao', $config->decreto_criacao) }}"
                                   class="form-control @error('decreto_criacao') is-invalid @enderror" maxlength="255" placeholder="Ex.: Decreto Executivo n.º 00/00, de 1 de Janeiro">
                            @error('decreto_criacao')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="nome_director" class="form-label">Nome do(a) Director(a)</label>
                            <input id="nome_director" type="text" name="nome_director" value="{{ old('nome_director', $config->nome_director) }}"
                                   class="form-control @error('nome_director') is-invalid @enderror" maxlength="255" placeholder="Sai por baixo da assinatura">
                            @error('nome_director')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="nome_subdirector" class="form-label">Nome do(a) Subdirector(a) Pedagógico(a)</label>
                            <input id="nome_subdirector" type="text" name="nome_subdirector" value="{{ old('nome_subdirector', $config->nome_subdirector) }}"
                                   class="form-control @error('nome_subdirector') is-invalid @enderror" maxlength="255" placeholder="Sai por baixo da assinatura">
                            @error('nome_subdirector')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="endereco" class="form-label">Endereço</label>
                            <input id="endereco" type="text" name="endereco" value="{{ old('endereco', $config->endereco) }}"
                                   class="form-control @error('endereco') is-invalid @enderror" maxlength="255"
                                   autocomplete="street-address" placeholder="Rua, bairro, município e província">
                            @error('endereco')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </section>

            <section class="card school-settings-card mb-4" aria-labelledby="plans-heading">
                <div class="card-header">
                    <span class="school-settings-section-icon"><i class="bi bi-mortarboard"></i></span>
                    <div>
                        <h2 id="plans-heading">Planos de estudos e qualificações</h2>
                        <p>Saem nas declarações e no certificado. O que ficar vazio não aparece.</p>
                    </div>
                </div>
                <div class="card-body">
                    <p class="form-text mt-0">Um curso com um campo vazio usa o do seu nível de ensino. Se um valor não serve para todos os cursos, não o escreva no nível.</p>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" style="min-width: 640px">
                            <thead>
                                <tr>
                                    <th style="width: 28%">Nível ou curso</th>
                                    <th>Decreto que aprova o plano de estudos</th>
                                    <th style="width: 24%">Nível do QNQ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach (['niveis' => 'Níveis de ensino', 'cursos' => 'Cursos'] as $grupo => $titulo)
                                    @if ($planos[$grupo]->isNotEmpty())
                                        <tr class="table-light"><th colspan="3" scope="colgroup">{{ $titulo }}</th></tr>
                                    @endif
                                    @foreach ($planos[$grupo] as $linha)
                                        <tr>
                                            <td>{{ $linha->nome }}</td>
                                            @foreach (['decreto_plano_estudos' => ['Decreto do plano de estudos', 255, 'Ex.: Decreto Executivo n.º 00/00'], 'nivel_qnq' => ['Nível do QNQ', 60, 'Ex.: Nível 5']] as $campo => [$nome, $maximo, $exemplo])
                                                <td>
                                                    <input type="text" name="planos[{{ $grupo }}][{{ $linha->id }}][{{ $campo }}]" maxlength="{{ $maximo }}"
                                                           value="{{ old("planos.{$grupo}.{$linha->id}.{$campo}", $linha->{$campo}) }}"
                                                           class="form-control form-control-sm @error("planos.{$grupo}.{$linha->id}.{$campo}") is-invalid @enderror"
                                                           placeholder="{{ $exemplo }}" aria-label="{{ $nome }} — {{ $linha->nome }}">
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="card school-settings-card mb-4" aria-labelledby="school-brand-heading">
                <div class="card-header">
                    <span class="school-settings-section-icon"><i class="bi bi-image"></i></span>
                    <div>
                        <h2 id="school-brand-heading">Identidade visual</h2>
                        <p>O logótipo é apresentado no sistema e nos documentos escolares.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-4 align-items-center">
                        <div class="col-md-7">
                            <label for="logoInput" class="form-label">Logótipo da escola</label>
                            <input type="file" name="logo" id="logoInput"
                                   class="form-control @error('logo') is-invalid @enderror"
                                   accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                            <div class="form-text">PNG (com fundo transparente, de preferência) ou JPG, em alta resolução. Tamanho máximo: {{ str_replace('.', ',', round(\App\Services\Modelos\ImagemDocumento::limiteKb() / 1024, 1)) }} MB.</div>
                            @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <div class="school-logo-preview" aria-live="polite">
                                <span id="logoPlaceholder" class="{{ $config->logo ? 'd-none' : '' }}">
                                    <i class="bi bi-image"></i> Pré-visualização do logótipo
                                </span>
                                <img id="logoPreview"
                                     src="{{ $config->logo ? asset('storage/' . $config->logo) : '' }}"
                                     alt="Pré-visualização do logótipo da escola"
                                     class="{{ $config->logo ? '' : 'd-none' }}">
                            </div>
                            @if ($config->logo)
                                <p class="small text-muted text-center mt-2 mb-0">Logótipo actualmente guardado</p>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <section class="card school-settings-card mb-4" aria-labelledby="rules-heading">
                <div class="card-header">
                    <span class="school-settings-section-icon"><i class="bi bi-list-check"></i></span>
                    <div>
                        <h2 id="rules-heading">Regras de avaliação</h2>
                        <p>Decreto Executivo n.º 106/26. Sem estas regras, uma negativa final reprova o aluno.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="regra_recurso" name="regra_recurso" value="1" @checked(old('regra_recurso', $config->regra_recurso))>
                        <label class="form-check-label" for="regra_recurso"><strong>Exame de Recurso (6.ª, 9.ª e 12.ª)</strong></label>
                        <div class="form-text">Até 2 negativas de 3 a 4 na 6.ª; até 3 negativas de 6 a 9 na 9.ª e 12.ª. A nota de recurso substitui a anterior.</div>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="regra_transicao_condicional" name="regra_transicao_condicional" value="1" @checked(old('regra_transicao_condicional', $config->regra_transicao_condicional))>
                        <label class="form-check-label" for="regra_transicao_condicional"><strong>Transição com negativas de 7 a 9 (7.ª, 8.ª, 10.ª e 11.ª)</strong></label>
                        <div class="form-text">Até 2 disciplinas na 7.ª e 8.ª, até 3 na 10.ª e 11.ª, com Exame Extraordinário até ao I Trimestre.</div>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="regra_faltas" name="regra_faltas" value="1" @checked(old('regra_faltas', $config->regra_faltas))>
                        <label class="form-check-label" for="regra_faltas"><strong>Reprovação por faltas não justificadas</strong></label>
                        <div class="form-text">Da 7.ª à 12.ª precisa do horário da turma e das datas dos trimestres no ano lectivo. No Primário exige 2/3 de presenças.</div>
                    </div>
                </div>
            </section>

            <section class="card school-settings-card mb-4" aria-labelledby="license-heading">
                <div class="card-header">
                    <span class="school-settings-section-icon school-settings-license-icon"><i class="bi bi-shield-check"></i></span>
                    <div>
                        <h2 id="license-heading">Licença do sistema</h2>
                        <p>Defina a data de validade ou deixe sem prazo.</p>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label for="data_expiracao" class="form-label">Data de expiração</label>
                            <input id="data_expiracao" type="date" name="data_expiracao"
                                   class="form-control @error('data_expiracao') is-invalid @enderror"
                                   value="{{ old('data_expiracao', $config->data_expiracao?->format('Y-m-d')) }}">
                            @error('data_expiracao')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">
                                Estado actual:
                                <strong>{{ $config->data_expiracao ? $config->data_expiracao->format('d/m/Y') : 'Sem prazo definido' }}</strong>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-license-days="7">+ 1 semana</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-license-days="30">+ 1 mês</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-license-days="90">+ 3 meses</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-license-days="365">+ 1 ano</button>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="clearLicenseDate">Sem prazo</button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="school-settings-actions">
                <span class="small text-muted">As alterações são guardadas na base de dados.</span>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Guardar configurações
                </button>
            </div>
        </form>
    </div>

    <script>
        const logoInput = document.getElementById('logoInput');
        const logoPreview = document.getElementById('logoPreview');
        const logoPlaceholder = document.getElementById('logoPlaceholder');
        let previewUrl = null;

        logoInput.addEventListener('change', (event) => {
            const file = event.target.files[0];
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
            if (!file) return;

            previewUrl = URL.createObjectURL(file);
            logoPreview.src = previewUrl;
            logoPreview.classList.remove('d-none');
            logoPlaceholder.classList.add('d-none');
        });

        document.querySelectorAll('[data-license-days]').forEach((button) => {
            button.addEventListener('click', () => {
                const date = new Date();
                date.setDate(date.getDate() + Number(button.dataset.licenseDays));
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                document.getElementById('data_expiracao').value = `${year}-${month}-${day}`;
            });
        });

        document.getElementById('clearLicenseDate').addEventListener('click', () => {
            document.getElementById('data_expiracao').value = '';
        });
    </script>
</x-app-layout>
