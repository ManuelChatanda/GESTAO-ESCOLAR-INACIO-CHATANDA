<x-app-layout>
    <div class="container-fluid py-3 modelo-editor">
        @include('modelos-documentos._mensagens')
        @include('modelos-documentos._topo')

        <div class="modelo-barra card mb-2"><div class="card-body p-2 d-flex flex-wrap gap-1 align-items-center" id="mBarra">
            <select class="form-select form-select-sm" data-cmd="fonte" aria-label="Letra" style="width: 130px">
                <option value="">Letra</option><option value="helvetica">Arial</option><option value="times">Times</option><option value="courier">Courier</option><option value="dejavu">DejaVu</option>
            </select>
            <select class="form-select form-select-sm" data-cmd="tamanho" aria-label="Tamanho" style="width: 95px">
                <option value="">Tam.</option>@foreach ([8, 9, 10, 11, 12, 13, 14, 16, 18, 20, 24, 28, 36, 48] as $t)<option value="{{ $t }}">{{ $t }} pt</option>@endforeach
            </select>
            @foreach ([['bold', 'type-bold', 'Negrito'], ['italic', 'type-italic', 'Itálico'], ['underline', 'type-underline', 'Sublinhado'], ['justifyLeft', 'text-left', 'À esquerda'], ['justifyCenter', 'text-center', 'Ao centro'], ['justifyRight', 'text-right', 'À direita'], ['justifyFull', 'justify', 'Justificado'], ['insertUnorderedList', 'list-ul', 'Lista'], ['insertOrderedList', 'list-ol', 'Lista numerada'], ['undo', 'arrow-counterclockwise', 'Desfazer'], ['redo', 'arrow-clockwise', 'Refazer'], ['removeFormat', 'eraser', 'Limpar formatação']] as [$cmd, $icone, $nome])
                <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="{{ $cmd }}" title="{{ $nome }}" aria-label="{{ $nome }}"><i class="bi bi-{{ $icone }}"></i></button>
            @endforeach
            <input type="color" class="form-control form-control-sm form-control-color" data-cmd="cor" title="Cor da letra" aria-label="Cor da letra">
            <select class="form-select form-select-sm" data-cmd="linha" aria-label="Espaço entre linhas" style="width: 105px">
                <option value="">Linhas</option><option>1</option><option>1.15</option><option>1.5</option><option>1.8</option><option>2</option>
            </select>
            <select class="form-select form-select-sm" data-cmd="campo" aria-label="Inserir campo" style="width: 190px" id="mCampos"><option value="">+ Campo do aluno</option></select>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="logotipo">+ Logótipo</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="insignia">+ Insígnia</button>
            @isset ($configuracao['campos']['imagens']['qr'])<button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="qr">+ QR</button>@endisset
            <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="fotografia">+ Fotografia</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="imagem">+ Imagem</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="tabela">+ Tabela</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="traco">+ Linha</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="pagina">+ Nova página</button>
        </div>
        <div class="card-footer p-2 d-flex flex-wrap gap-2 align-items-center" id="mBarraImagem" hidden>
            <strong class="small">Imagem:</strong>
            <label class="small">Largura <input type="number" min="3" max="400" step="0.5" id="mImgW" class="form-control form-control-sm d-inline-block" style="width: 85px"> mm</label>
            <label class="small">Altura <input type="number" min="3" max="400" step="0.5" id="mImgH" class="form-control form-control-sm d-inline-block" style="width: 85px" placeholder="auto"> mm</label>
            <select id="mImgLado" class="form-select form-select-sm" style="width: 190px" aria-label="Posição da imagem"><option value="">Na linha do texto</option><option value="left">À esquerda do texto</option><option value="right">À direita do texto</option></select>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="mImgTrocar">Trocar imagem</button>
            <button type="button" class="btn btn-sm btn-outline-danger" id="mImgTirar">Tirar</button>
        </div>
        <div class="card-footer p-2 d-flex flex-wrap gap-1 align-items-center" id="mBarraTabela" hidden>
            <strong class="small me-1">Tabela:</strong>
            @foreach (['linha+' => '+ Linha', 'linha-' => '− Linha', 'coluna+' => '+ Coluna', 'coluna-' => '− Coluna', 'bordas' => 'Com/sem linhas', 'tirar' => 'Tirar tabela'] as $acao => $nome)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-tabela="{{ $acao }}">{{ $nome }}</button>
            @endforeach
        </div></div>

        <div class="modelo-folha-fora">
            <div id="mFolha">
                <div id="mTexto" contenteditable="true" spellcheck="true" lang="pt" role="textbox" aria-multiline="true" aria-label="Texto do modelo"></div>
                <div id="mRodape" contenteditable="true" lang="pt" role="textbox" aria-multiline="true" aria-label="Rodapé" data-vazio="Rodapé (opcional)"></div>
            </div>
        </div>

        <div class="card mt-3"><div class="card-body row g-2 align-items-end">
            <div class="col-6 col-md-2"><label class="form-label small" for="mLargura">Folha: largura (mm)</label><input type="number" id="mLargura" class="form-control form-control-sm" min="30" max="450" step="0.1"></div>
            <div class="col-6 col-md-2"><label class="form-label small" for="mAltura">Altura (mm)</label><input type="number" id="mAltura" class="form-control form-control-sm" min="30" max="450" step="0.1"></div>
            @foreach (['cima' => 'Margem de cima', 'baixo' => 'De baixo', 'esquerda' => 'Esquerda', 'direita' => 'Direita'] as $lado => $nome)
                <div class="col-6 col-md-2"><label class="form-label small" for="mM_{{ $lado }}">{{ $nome }} (mm)</label><input type="number" id="mM_{{ $lado }}" data-margem="{{ $lado }}" class="form-control form-control-sm" min="0" max="80" step="0.5"></div>
            @endforeach
            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="mFundo">Papel timbrado ou moldura (fundo)</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="mSemFundo">Tirar fundo</button>
                <form method="POST" action="{{ route('modelos-documentos.word', $modelo) }}" enctype="multipart/form-data" id="mWord">
                    @csrf
                    <label class="btn btn-sm btn-outline-secondary mb-0">Substituir por outro Word<input type="file" name="word" accept=".docx" hidden></label>
                </form>
            </div>
        </div></div>
    </div>
    @vite('resources/js/modelos/texto.js')
</x-app-layout>
