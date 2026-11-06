<x-app-layout>
    <div class="mb-3">
        <h2 class="fs-4 mb-1">Alertas da escola</h2>
        <p class="text-muted mb-0">Avisos internos de cobranças, renovações e resultados que aguardam confirmação.</p>
    </div>
    @if (session('sucesso'))<div class="alert alert-success">{{ session('sucesso') }}</div>@endif
    <div class="alert alert-info">
        Os alertas são actualizados diariamente pelo agendador do Laravel. Para os receber automaticamente, o servidor deve executar o comando <code>schedule:run</code> a cada minuto.
    </div>
    <div class="card">
        <div class="list-group list-group-flush">
            @forelse ($alertas as $alerta)
                <div class="list-group-item d-flex justify-content-between align-items-start gap-3 {{ $alerta->lida_em ? '' : 'bg-light' }}">
                    <div>
                        <div class="fw-semibold">{{ $alerta->titulo }} @if(!$alerta->lida_em)<span class="badge text-bg-primary">Novo</span>@endif</div>
                        <div class="text-muted">{{ $alerta->mensagem }}</div>
                        <div class="small text-muted mt-1">{{ $alerta->created_at->format('d/m/Y H:i') }}</div>
                    </div>
                    @if (!$alerta->lida_em)
                        <form method="POST" action="{{ route('alertas.lido', $alerta) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-primary text-nowrap">Marcar como lido</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="list-group-item text-center text-muted py-4">Não há alertas activos neste momento.</div>
            @endforelse
        </div>
    </div>
    <div class="mt-3">{{ $alertas->links() }}</div>
</x-app-layout>
