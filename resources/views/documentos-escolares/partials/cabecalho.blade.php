@php($insignia = \App\Services\DocumentoOficial::insignia())
<table class="cabecalho">
    <tr>
        <td class="lado">@if ($logoBase64)<img class="logo" src="{{ $logoBase64 }}" alt="Logótipo da escola">@endif</td>
        <td>
            @if ($insignia)<img class="insignia" src="{{ $insignia }}" alt="Insígnia da República de Angola">@endif
            <div class="instituicao">
                <div>República de Angola</div>
                <div>Ministério da Educação</div>
                <div>{{ $escola?->governo_provincial ?: 'Governo Provincial de Luanda' }}</div>
                <div class="escola">{{ $escola?->nome_escola ?? 'Instituição de ensino' }}</div>
            </div>
            @if ($escola?->decreto_criacao)<div class="criacao">{{ $escola->decreto_criacao }}</div>@endif
        </td>
        <td class="lado">
            @if (($comQr ?? false) && isset($registo, $qr))
                <img class="qr" src="{{ $qr }}" alt="Código QR de verificação">
                <div class="codigo">{{ $registo->codigoLegivel() }}</div>
                @if ($registo->codigo_nacional && ! $registo->temLinkNacional())<div class="codigo">Plataforma Nacional: {{ $registo->codigo_nacional }}</div>@endif
            @endif
        </td>
    </tr>
</table>
