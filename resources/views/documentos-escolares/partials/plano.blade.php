{{-- Só aparece o que estiver preenchido nas Configurações da Escola. --}}
@php($partes = array_filter([
    $plano['decreto'] ? 'Plano de estudos aprovado por: '.$plano['decreto'].'.' : null,
    $plano['qnq'] ? 'Quadro Nacional de Qualificações: '.$plano['qnq'].'.' : null,
]))
@if ($partes)
    <p class="plano">{{ implode(' ', $partes) }}</p>
@endif
