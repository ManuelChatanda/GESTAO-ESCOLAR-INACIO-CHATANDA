<x-app-layout>
    <div class="container-fluid py-3 modelo-editor">
        @include('modelos-documentos._mensagens')
        @include('modelos-documentos._topo')

        <div class="modelo-grelha">
            <aside class="card modelo-painel"><div class="card-body p-2">
                <h2 class="h6">Juntar</h2>
                <div class="d-grid gap-1 mb-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-juntar="texto"><i class="bi bi-fonts"></i> Texto livre</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-juntar="ficheiro"><i class="bi bi-image"></i> Imagem (assinatura, carimbo…)</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-juntar="forma"><i class="bi bi-square-fill"></i> Rectângulo (tapa ou decora)</button>
                </div>
                <div id="mCampos"></div>
            </div></aside>

            <div class="modelo-centro">
                <div class="d-flex flex-wrap gap-1 mb-2 align-items-center">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Face">
                        <button type="button" class="btn btn-outline-primary active" data-face="frente">Frente</button>
                        <button type="button" class="btn btn-outline-primary" data-face="verso">Verso</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mFundo">Trocar fundo</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mEndireitar">Endireitar e recortar</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mSemFundo">Tirar fundo</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="mDesfazer" title="Ctrl+Z" disabled><i class="bi bi-arrow-counterclockwise"></i> Desfazer</button>
                    <label class="small ms-2"><input type="checkbox" id="mExemplos" checked> Mostrar exemplos</label>
                </div>
                <div id="mAvisoFundo" class="alert alert-warning py-2 small" hidden></div>
                <div id="mPalcoFora"><div id="mPalco" tabindex="0" aria-label="Documento. Use as setas para mover o campo escolhido."></div></div>
                <p class="small text-muted mt-2 mb-0">Arraste para mover. Puxe o canto para mudar o tamanho. As setas movem 0,5 mm (com Shift, 5 mm).</p>
            </div>

            <aside class="card modelo-painel"><div class="card-body p-2" id="mPropriedades"></div></aside>
        </div>
    </div>

    <dialog id="mRecorte" class="modelo-dialogo">
        <h2 class="h5">Endireitar e recortar</h2>
        <p class="small text-muted mb-2">Arraste os quatro pontos para os cantos do documento na fotografia.</p>
        <canvas id="mTela"></canvas>
        <div class="d-flex gap-2 mt-2 justify-content-end">
            <button type="button" class="btn btn-link" data-recorte="cancelar">Cancelar</button>
            <button type="button" class="btn btn-outline-secondary" data-recorte="inteira">Usar a imagem inteira</button>
            <button type="button" class="btn btn-primary" data-recorte="aplicar">Aplicar</button>
        </div>
    </dialog>
    @vite('resources/js/modelos/imagem.js')
</x-app-layout>
