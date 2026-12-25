<x-app-layout>
    <style>
        .modal { z-index: 9999 !important; }
        .modal-backdrop { z-index: 9998 !important; }
        .modal-dialog { z-index: 10000 !important; }
        .documentos-actions .btn { white-space: nowrap; }
    </style>

    <div class="container-fluid">

        {{-- Mensagens flash --}}
        @if(session('sucesso'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('sucesso') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('erro'))
            <div class="alert alert-warning alert-dismissible fade show d-flex align-items-start gap-2 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-4 text-warning mt-1"></i>
                <div class="flex-grow-1">
                    <strong>Atenção</strong>
                    <div>{{ session('erro') }}</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <strong>⚠️ Atenção:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $erro)
                        <li>{{ $erro }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">📄 Emissão de Documentos Escolares</h5>
                <small class="text-muted">
                    <i class="bi bi-info-circle"></i>
                    Cada emissão é cobrada separadamente. Segunda via também é paga.
                </small>
            </div>

            <div class="card-body">
                {{-- Pesquisa --}}
                <form method="GET" class="mb-3">
                    <div class="input-group">
                        <input type="text" name="pesquisa" class="form-control"
                               placeholder="Pesquisar por nome ou nº de matrícula..."
                               value="{{ request('pesquisa') }}">
                        <button class="btn btn-primary" type="submit">🔍 Pesquisar</button>
                    </div>
                </form>

                {{-- Tabela --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Aluno</th>
                                <th>Turma</th>
                                <th>Ano Lectivo</th>
                                <th class="text-center" style="min-width: 220px;">Documentos</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($matriculas as $matricula)
                                @php
                                    $pagos = $matricula->mensalidades()
                                        ->where('estado', 'pago')
                                        ->whereNotNull('documento_emitido_em')
                                        ->pluck('tipo')
                                        ->toArray();

                                    $disponiveis = $matricula->mensalidades()
                                        ->where('estado', 'pago')
                                        ->whereNull('documento_emitido_em')
                                        ->pluck('tipo')
                                        ->toArray();

                                    $pendentes = $matricula->mensalidades()
                                        ->whereIn('estado', ['pendente', 'atrasado'])
                                        ->get()
                                        ->keyBy('tipo');
                                @endphp

                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>
                                        <strong>{{ $matricula->aluno?->nome_completo }}</strong>
                                        <br>
                                        <small class="text-muted">{{ $matricula->aluno?->numero_matricula }}</small>
                                    </td>
                                    <td>{{ $matricula->turma?->nome }}</td>
                                    <td>{{ $matricula->anoLectivo?->designacao }}</td>
                                    <td class="text-center documentos-actions" style="min-width: 220px;">
                                        <div class="d-flex flex-column gap-1 align-items-stretch">

                                            @include('documentos-escolares.partials.emitir', ['tipo' => 'declaracao_notas', 'taxa' => 'declaracao_notas', 'rota' => 'documentos-escolares.declaracao-notas', 'rotulo' => 'Decl. c/ Notas'])
                                            @include('documentos-escolares.partials.emitir', ['tipo' => 'declaracao_frequencia', 'taxa' => 'declaracao_simples', 'rota' => 'documentos-escolares.declaracao-frequencia', 'rotulo' => 'Decl. s/ Notas'])

                                            {{-- 📊 Boletim --}}
                                            @if(isset($pendentes['boletim']))
                                                <button class="btn btn-sm btn-warning w-100" disabled
                                                    title="Pague {{ number_format($pendentes['boletim']->valor, 2, ',', '.') }} Kz no financeiro">
                                                    ⏳ Boletim
                                                </button>
                                            @elseif(in_array('boletim', $disponiveis))
                                                <button type="button" class="btn btn-sm btn-success w-100"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalBoletim{{ $matricula->id }}">
                                                    ✅ Boletim
                                                </button>
                                            @elseif(in_array('boletim', $pagos))
                                                <button type="button" class="btn btn-sm btn-outline-primary w-100"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalBoletim{{ $matricula->id }}">
                                                    💰 2.ª via Boletim
                                                </button>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-primary w-100"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalBoletim{{ $matricula->id }}">
                                                    💰 Boletim
                                                </button>
                                            @endif

                                            {{-- 🪪 Cartão --}}
                                            @if(isset($pendentes['cartao_estudante']))
                                                <button class="btn btn-sm btn-warning w-100" disabled
                                                    title="Pague {{ number_format($pendentes['cartao_estudante']->valor, 2, ',', '.') }} Kz no financeiro">
                                                    ⏳ Cartão
                                                </button>
                                            @elseif(in_array('cartao_estudante', $disponiveis))
                                                <a href="{{ route('documentos-escolares.cartao', $matricula) }}"
                                                   class="btn btn-sm btn-success w-100 js-gera-pdf" target="_blank">
                                                    ✅ Cartão
                                                </a>
                                            @elseif(in_array('cartao_estudante', $pagos))
                                                <a href="{{ route('documentos-escolares.cartao', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank">
                                                    💰 2.ª via Cartão
                                                </a>
                                            @else
                                                <a href="{{ route('documentos-escolares.cartao', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank">
                                                    💰 Cartão
                                                </a>
                                            @endif

                                            @include('documentos-escolares.partials.emitir', ['tipo' => 'certificado', 'taxa' => 'certificado', 'rota' => 'documentos-escolares.certificado', 'rotulo' => 'Certificado'])

                                            {{-- 📎 Outros documentos criados pela escola (gratuitos) --}}
                                            @foreach ($outrosModelos as $outro)
                                                <a href="{{ route('documentos-escolares.outro', [$matricula, $outro]) }}"
                                                   class="btn btn-sm btn-outline-secondary w-100" target="_blank">
                                                    📎 {{ $outro->nome }}
                                                </a>
                                            @endforeach

                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        Nenhuma matrícula encontrada.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $matriculas->links() }}
            </div>
        </div>
    </div>

    {{-- MODAIS DO BOLETIM --}}
    @foreach($matriculas as $matricula)
        <div class="modal fade" id="modalBoletim{{ $matricula->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="GET"
                      action="{{ route('documentos-escolares.boletim', $matricula) }}"
                      target="_blank"
                      class="modal-content js-form-gera-pdf">
                    <div class="modal-header">
                        <h5 class="modal-title">📊 Boletim - {{ $matricula->aluno?->nome_completo }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Escolha o trimestre:</label>
                        <select name="periodo" class="form-select" required>
                            <option value="1_trimestre">1.º Trimestre</option>
                            <option value="2_trimestre">2.º Trimestre</option>
                            <option value="3_trimestre">3.º Trimestre</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Gerar Boletim</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach

    {{-- NÚMERO DA DECLARAÇÃO OU CERTIFICADO --}}
    <div class="modal fade" id="modalEmitir" tabindex="-1" aria-labelledby="modalEmitirTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="GET" target="_blank" class="modal-content js-form-gera-pdf">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEmitirTitulo"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3" data-aluno></p>
                    <label class="form-label" for="emitirNumero">Número do documento</label>
                    <div class="input-group">
                        <input type="text" inputmode="numeric" pattern="[0-9]{1,8}" name="numero" id="emitirNumero" class="form-control" autocomplete="off" title="Só algarismos">
                        <span class="input-group-text">/{{ now('Africa/Luanda')->year }}</span>
                    </div>
                    <div class="form-text"><span data-ultimo></span> Se deixar vazio, sai um traço para escrever à mão.</div>
                    <div data-nacional>
                        <label class="form-label mt-3" for="emitirNacional">Código ou link da Plataforma Nacional</label>
                        <input type="text" name="codigo_nacional" id="emitirNacional" class="form-control" maxlength="300" autocomplete="off">
                        <div class="form-text">Opcional. Com um link (https://…), o QR do certificado leva à Plataforma Nacional; sem ele, leva à página de verificação da escola.</div>
                        @if ($qrSoLocal)
                            <div class="alert alert-warning small mt-2 mb-0">O sistema está num endereço local: o QR da escola só abre nesta rede. Para abrir em qualquer telemóvel, o sistema tem de estar publicado e com o <code>APP_URL</code> preenchido.</div>
                        @endif
                    </div>
                    <div class="alert alert-info small mt-3 mb-0" data-falta>
                        Falta na ficha: <strong></strong>. Sai em branco, para preencher à mão. <a href="#" target="_blank">Completar a ficha</a>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Emitir PDF</button>
                </div>
            </form>
        </div>
    </div>

    {{-- ✅ REFRESH AUTOMÁTICO após gerar PDF (substitui o F5 manual) --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const RECARREGAR_APOS_MS = 800;

            // Declarações e certificado: pede o número antes de emitir
            const modal = document.getElementById('modalEmitir');
            document.querySelectorAll('[data-emitir]').forEach(link => {
                link.addEventListener('click', (ev) => {
                    ev.preventDefault();
                    const d = link.dataset;
                    modal.querySelector('form').action = link.href;
                    modal.querySelector('.modal-title').textContent = d.titulo;
                    modal.querySelector('[data-aluno]').textContent = d.aluno;
                    modal.querySelector('[name=numero]').value = d.numero;
                    modal.querySelector('[data-ultimo]').textContent = d.ultimo ? `Último número usado este ano: ${d.ultimo}.` : 'Ainda não há números registados este ano.';
                    const nacional = modal.querySelector('[data-nacional]');
                    nacional.hidden = d.emitir !== 'certificado';
                    nacional.querySelector('input').disabled = nacional.hidden;
                    nacional.querySelector('input').value = '';
                    const falta = modal.querySelector('[data-falta]');
                    falta.hidden = !d.falta;
                    falta.querySelector('strong').textContent = d.falta;
                    falta.querySelector('a').href = d.ficha;
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                });
            });
            modal.addEventListener('shown.bs.modal', () => modal.querySelector('[name=numero]').focus());

            // Links que geram PDF directamente (cartão e documentos por pagar)
            document.querySelectorAll('.js-gera-pdf:not([data-emitir])').forEach(link => {
                link.addEventListener('click', () => {
                    setTimeout(() => window.location.reload(), RECARREGAR_APOS_MS);
                });
            });

            // Formulário do modal do boletim (submit gera PDF)
            document.querySelectorAll('.js-form-gera-pdf').forEach(form => {
                form.addEventListener('submit', () => {
                    setTimeout(() => window.location.reload(), RECARREGAR_APOS_MS);
                });
            });
        });
    </script>
</x-app-layout>