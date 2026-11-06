<div class="header">
    @if ($logoBase64)
        <img class="logo" src="{{ $logoBase64 }}" alt="Logótipo da escola">
    @endif
    <div class="escola">{{ $escola->nome_escola ?? 'Instituição de ensino' }}</div>
    @if ($escola?->nif)
        <div class="muted">NIF: {{ $escola->nif }}</div>
    @endif
    @if ($escola?->endereco)
        <div class="muted">{{ $escola->endereco }}</div>
    @endif
    @if ($escola?->telefone || $escola?->email)
        <div class="muted">
            @if ($escola?->telefone)Telefone: {{ $escola->telefone }}@endif
            @if ($escola?->telefone && $escola?->email) · @endif
            @if ($escola?->email){{ $escola->email }}@endif
        </div>
    @endif
</div>
