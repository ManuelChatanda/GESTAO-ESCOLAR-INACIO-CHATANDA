<div style="font-size: 11px; font-weight: bold; text-transform: uppercase; line-height: 1.4;">
    <div>República de Angola</div>
    <div>{{ $escola?->governo_provincial ?? 'Governo Provincial de Luanda' }}</div>
    <div>Gabinete Provincial da Educação</div>
    @if ($escola?->nome_escola)
        <div>{{ $escola->nome_escola }}</div>
    @endif
</div>
