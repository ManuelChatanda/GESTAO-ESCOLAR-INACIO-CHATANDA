@php($contactos = array_filter([
    $escola?->endereco,
    $escola?->telefone ? 'Tel.: '.$escola->telefone : null,
    $escola?->email,
    $escola?->nif ? 'NIF: '.$escola->nif : null,
]))
@if ($contactos)
    <div class="rodape">{{ implode(' · ', $contactos) }}</div>
@endif
