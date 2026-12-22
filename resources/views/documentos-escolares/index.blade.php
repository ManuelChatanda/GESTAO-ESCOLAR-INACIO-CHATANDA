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

                                            {{-- 📄 Declaração COM Notas --}}
                                            @if(isset($pendentes['declaracao_notas']))
                                                <button class="btn btn-sm btn-warning w-100" disabled
                                                    title="Pague {{ number_format($pendentes['declaracao_notas']->valor, 2, ',', '.') }} Kz no financeiro">
                                                    ⏳ Decl. c/ Notas
                                                </button>
                                            @elseif(in_array('declaracao_notas', $disponiveis))
                                                <a href="{{ route('documentos-escolares.declaracao-notas', $matricula) }}"
                                                   class="btn btn-sm btn-success w-100 js-gera-pdf" target="_blank" title="Já pago — clica para emitir">
                                                    ✅ Decl. c/ Notas
                                                </a>
                                            @elseif(in_array('declaracao_notas', $pagos))
                                                <a href="{{ route('documentos-escolares.declaracao-notas', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank" title="Segunda via — nova cobrança será gerada">
                                                    💰 2.ª via Decl. c/ Notas
                                                </a>
                                            @else
                                                <a href="{{ route('documentos-escolares.declaracao-notas', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank">
                                                    💰 Decl. c/ Notas
                                                </a>
                                            @endif

                                            {{-- 📄 Declaração SEM Notas --}}
                                            @if(isset($pendentes['declaracao_simples']))
                                                <button class="btn btn-sm btn-warning w-100" disabled
                                                    title="Pague {{ number_format($pendentes['declaracao_simples']->valor, 2, ',', '.') }} Kz no financeiro">
                                                    ⏳ Decl. s/ Notas
                                                </button>
                                            @elseif(in_array('declaracao_simples', $disponiveis))
                                                <a href="{{ route('documentos-escolares.declaracao-frequencia', $matricula) }}"
                                                   class="btn btn-sm btn-success w-100 js-gera-pdf" target="_blank">
                                                    ✅ Decl. s/ Notas
                                                </a>
                                            @elseif(in_array('declaracao_simples', $pagos))
                                                <a href="{{ route('documentos-escolares.declaracao-frequencia', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank">
                                                    💰 2.ª via Decl. s/ Notas
                                                </a>
                                            @else
                                                <a href="{{ route('documentos-escolares.declaracao-frequencia', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank">
                                                    💰 Decl. s/ Notas
                                                </a>
                                            @endif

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

                                            {{-- 📜 Certificado --}}
                                            @if(isset($pendentes['certificado']))
                                                <button class="btn btn-sm btn-warning w-100" disabled
                                                    title="Pague {{ number_format($pendentes['certificado']->valor, 2, ',', '.') }} Kz no financeiro">
                                                    ⏳ Certificado
                                                </button>
                                            @elseif(in_array('certificado', $disponiveis))
                                                <a href="{{ route('documentos-escolares.certificado', $matricula) }}"
                                                   class="btn btn-sm btn-success w-100 js-gera-pdf" target="_blank">
                                                    ✅ Certificado
                                                </a>
                                            @elseif(in_array('certificado', $pagos))
                                                <a href="{{ route('documentos-escolares.certificado', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank">
                                                    💰 2.ª via Certificado
                                                </a>
                                            @else
                                                <a href="{{ route('documentos-escolares.certificado', $matricula) }}"
                                                   class="btn btn-sm btn-outline-primary w-100 js-gera-pdf" target="_blank">
                                                    💰 Certificado
                                                </a>
                                            @endif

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

    {{-- ✅ REFRESH AUTOMÁTICO após gerar PDF (substitui o F5 manual) --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const RECARREGAR_APOS_MS = 800;

            // Links que geram PDF directamente (declarações, cartão, certificado)
            document.querySelectorAll('.js-gera-pdf').forEach(link => {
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