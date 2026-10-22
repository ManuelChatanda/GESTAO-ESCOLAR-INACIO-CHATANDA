<x-app-layout>
    <div class="container py-4" style="max-width: 800px;">
        <h2 class="mb-4 fw-bold">⚙️ Configurações da Escola</h2>

        @if(session('sucesso')) 
            <div class="alert alert-success">{{ session('sucesso') }}</div> 
        @endif

        <form method="POST" action="{{ route('configuracoes.update') }}" class="card p-4 shadow-sm border-0" enctype="multipart/form-data">
            @csrf 
            @method('PUT')

            <div class="mb-3">
                <label class="form-label fw-bold">Nome da Escola</label>
                <input type="text" name="nome_escola" value="{{ $config->nome_escola }}" class="form-control" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-bold">NIF</label>
                <input type="text" name="nif" value="{{ $config->nif }}" class="form-control" placeholder="Ex: 5000000000">
            </div>

            {{-- ✅ LOGOTIPO COM PREVIEW --}}
            <div class="mb-4">
                <label class="form-label fw-bold">Logotipo da Escola</label>
                <input type="file" name="logo" id="logoInput" class="form-control" accept="image/*">
                <small class="text-muted">Formatos: JPG, PNG, SVG. Máx: 2MB.</small>

                <div class="mt-3">
                    <img id="logoPreview"
                         src="{{ $config->logo ? asset('storage/' . $config->logo) : '' }}"
                         alt="Pré-visualização do logo"
                         class="rounded border {{ $config->logo ? '' : 'd-none' }}"
                         style="max-height: 120px; background: #f8fafc; padding: 8px;">
                </div>
            </div>

            <hr class="my-4">

            {{-- ✅ DATA DE EXPIRAÇÃO --}}
            <div class="mb-3">
                <label class="form-label fw-bold">
                    <i class="bi bi-calendar-check me-1 text-primary"></i>
                    Data de Expiração da Licença
                </label>
                <input type="date"
                       name="data_expiracao"
                       class="form-control"
                       value="{{ $config->data_expiracao ? $config->data_expiracao->format('Y-m-d') : '' }}">
                <small class="text-muted">
                    Deixa em branco para licença sem prazo.
                    Atualmente: 
                    <strong>
                        {{ $config->data_expiracao ? $config->data_expiracao->format('d/m/Y') : 'Sem prazo' }}
                    </strong>
                </small>
            </div>

            <div class="d-flex gap-2 mb-4 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setData(7)">+ 1 Semana</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setData(30)">+ 1 Mês</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setData(90)">+ 3 Meses</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setData(365)">+ 1 Ano</button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="limparData()">Limpar</button>
            </div>

            <button class="btn btn-primary w-100 py-2 fw-bold">
                <i class="bi bi-save me-1"></i> Guardar Configurações
            </button>
        </form>
    </div>

    <script>
        // ✅ Preview do logo ao escolher ficheiro
        document.getElementById('logoInput').addEventListener('change', function (event) {
            const file = event.target.files[0];
            const preview = document.getElementById('logoPreview');

            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.classList.remove('d-none');
                };
                reader.readAsDataURL(file);
            } else {
                preview.src = '';
                preview.classList.add('d-none');
            }
        });

        function setData(dias) {
            const data = new Date();
            data.setDate(data.getDate() + dias);
            const dataFormatada = data.toISOString().split('T')[0];
            document.querySelector('input[name="data_expiracao"]').value = dataFormatada;
        }

        function limparData() {
            document.querySelector('input[name="data_expiracao"]').value = '';
        }
    </script>
</x-app-layout>