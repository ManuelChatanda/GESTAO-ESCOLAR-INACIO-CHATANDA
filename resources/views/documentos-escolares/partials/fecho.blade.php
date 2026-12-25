<div class="fecho">
    <p class="data">{{ \App\Services\DocumentoOficial::local($escola) }}, aos {{ \App\Services\Modelos\CamposDocumento::extenso($emitidoEm) }}.</p>
    <div class="assinatura">
        <strong>O(A) Director(a)</strong>
        <div class="linha"></div>
        {{ $escola?->nome_director }}
    </div>
</div>
