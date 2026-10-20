<x-app-layout>
    <div class="mb-4">
        <p class="text-body-secondary small mb-1">Administração</p>
        <h2 class="fs-4 mb-1">Histórico de alterações</h2>
        <p class="text-body-secondary mb-0">Notas, matrículas, cobranças, pagamentos e decisões anuais.</p>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('auditoria.index') }}" class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2">
                    <label for="entidade" class="form-label">Registo</label>
                    <select id="entidade" name="entidade" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($entidades as $entidade)
                            <option value="{{ $entidade }}" @selected(request('entidade') === $entidade)>{{ $entidade }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="acao" class="form-label">Ação</label>
                    <select id="acao" name="acao" class="form-select">
                        <option value="">Todas</option>
                        <option value="criado" @selected(request('acao') === 'criado')>Criado</option>
                        <option value="alterado" @selected(request('acao') === 'alterado')>Alterado</option>
                        <option value="removido" @selected(request('acao') === 'removido')>Removido</option>
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label for="user_id" class="form-label">Utilizador</label>
                    <select id="user_id" name="user_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($utilizadores as $utilizador)
                            <option value="{{ $utilizador->id }}" @selected((string) request('user_id') === (string) $utilizador->id)>
                                {{ $utilizador->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="de" class="form-label">De</label>
                    <input id="de" name="de" type="date" value="{{ request('de') }}" class="form-control">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label for="ate" class="form-label">Até</label>
                    <input id="ate" name="ate" type="date" value="{{ request('ate') }}" class="form-control">
                </div>
                <div class="col-sm-6 col-lg-1 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" aria-label="Filtrar">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                    <a href="{{ route('auditoria.index') }}" class="btn btn-outline-secondary" aria-label="Limpar filtros">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="fs-6 mb-0">Registos</h3>
            <span class="small text-body-secondary">{{ $registos->total() }} ocorrência(s)</span>
        </div>
        @if ($registos->isEmpty())
            <div class="card-body text-center text-body-secondary py-5">
                Ainda não há alterações registadas para estes filtros.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Data e hora</th>
                            <th>Utilizador</th>
                            <th>Ação</th>
                            <th>Registo</th>
                            <th>Alterações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($registos as $registo)
                            <tr>
                                <td class="text-nowrap">{{ $registo->created_at->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    {{ $registo->user->name ?? 'Sistema/utilizador removido' }}
                                    @if ($registo->ip)
                                        <div class="small text-body-secondary">{{ $registo->ip }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $registo->acao === 'removido' ? 'text-bg-danger' : ($registo->acao === 'criado' ? 'text-bg-success' : 'text-bg-primary') }}">
                                        {{ ucfirst($registo->acao) }}
                                    </span>
                                </td>
                                <td>{{ $registo->entidade }} #{{ $registo->entidade_id ?? '—' }}</td>
                                <td>
                                    <details>
                                        <summary>Ver dados</summary>
                                        <div class="row g-2 mt-1">
                                            @if ($registo->dados_antes)
                                                <div class="col-lg-6">
                                                    <span class="small fw-semibold">Antes</span>
                                                    <pre class="small bg-body-tertiary border rounded p-2 mb-0 text-wrap">{{ json_encode($registo->dados_antes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </div>
                                            @endif
                                            @if ($registo->dados_depois)
                                                <div class="col-lg-6">
                                                    <span class="small fw-semibold">Depois</span>
                                                    <pre class="small bg-body-tertiary border rounded p-2 mb-0 text-wrap">{{ json_encode($registo->dados_depois, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </div>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $registos->links() }}</div>
        @endif
    </div>
</x-app-layout>