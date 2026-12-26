<x-app-layout>
    @php($origem = old('origem', in_array($tipo, ['cartao', 'certificado']) ? 'imagem' : 'word'))
    <div class="container-fluid py-3" style="max-width: 980px">
        <a href="{{ route('modelos-documentos.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Modelos de documentos</a>
        <h1 class="h3 mt-1 mb-3">Novo modelo</h1>
        @include('modelos-documentos._mensagens')

        <form method="POST" action="{{ route('modelos-documentos.store') }}" enctype="multipart/form-data" id="novoModelo" data-limite="{{ $limiteMb }}">
            @csrf
            <div class="card mb-3"><div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="tipo">Documento</label>
                    <select name="tipo" id="tipo" class="form-select">
                        @foreach ($tipos as $chave => $nome)<option value="{{ $chave }}" @selected(old('tipo', $tipo) === $chave)>{{ $nome }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="nome">Nome do modelo</label>
                    <input name="nome" id="nome" class="form-control" maxlength="120" required value="{{ old('nome') }}" placeholder="Ex.: Cartão 2026/2027">
                </div>
            </div></div>

            <fieldset class="mb-3">
                <legend class="h6">Como quer começar?</legend>
                <div class="row g-3">
                    @foreach ([
                        'imagem' => ['bi-image', 'Foto ou imagem', 'Carrega o fundo e arrasta os campos para o sítio. Indicado para o cartão e o certificado.'],
                        'word' => ['bi-file-earmark-word', 'Documento Word', 'Escreve no Word com marcas como ${nome_aluno}. Indicado para declarações.'],
                        'texto' => ['bi-pencil-square', 'Texto do sistema', 'Parte de um texto já escrito e altera-o aqui, sem Word.'],
                    ] as $chave => [$icone, $titulo, $ajuda])
                        <div class="col-md-4">
                            <label class="modelo-origem h-100">
                                <input type="radio" name="origem" value="{{ $chave }}" @checked($origem === $chave)>
                                <i class="bi {{ $icone }}"></i><strong>{{ $titulo }}</strong>
                                <span class="small text-muted">{{ $ajuda }}</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <div class="card mb-3"><div class="card-body">
                <div data-origem="imagem texto" class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="folha">Tamanho</label>
                        <select id="folha" class="form-select">
                            <option value="85.6x54">Cartão (85,6 × 54 mm)</option>
                            <option value="54x85.6">Cartão ao alto (54 × 85,6 mm)</option>
                            <option value="210x297">A4 ao alto</option>
                            <option value="297x210">A4 ao baixo</option>
                            <option value="148x210">A5 ao alto</option>
                            <option value="">Outro tamanho</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="largura_mm">Largura (mm)</label>
                        <input type="number" step="0.1" min="30" max="450" name="largura_mm" id="largura_mm" class="form-control" value="{{ old('largura_mm') }}">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="altura_mm">Altura (mm)</label>
                        <input type="number" step="0.1" min="30" max="450" name="altura_mm" id="altura_mm" class="form-control" value="{{ old('altura_mm') }}">
                    </div>
                </div>

                <div data-origem="imagem" class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="frente">Imagem da frente</label>
                        <input type="file" name="frente" id="frente" class="form-control" accept="image/jpeg,image/png">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="verso">Imagem do verso (se tiver)</label>
                        <input type="file" name="verso" id="verso" class="form-control" accept="image/jpeg,image/png">
                    </div>
                    <p class="small text-muted mb-0">
                        JPG ou PNG até {{ str_replace('.', ',', $limiteMb) }} MB. Use o modelo em branco, digitalizado ou da gráfica. Uma foto de telemóvel pode ser endireitada no passo seguinte.
                        Sem imagem, começa com um desenho simples que pode alterar.
                    </p>
                </div>

                <div data-origem="word">
                    <label class="form-label" for="word">Documento Word (.docx)</label>
                    <input type="file" name="word" id="word" class="form-control" accept=".docx">
                    <p class="small text-muted mt-2 mb-2">
                        O Word só serve para criar o modelo: depois pode alterá-lo aqui, e o documento sai sempre em PDF.
                        <a id="exemploWord" href="#">Descarregar um exemplo já com as marcas</a>
                    </p>
                    <details>
                        <summary>Marcas que pode escrever no Word</summary>
                        @foreach ($marcas as $t => $grupos)
                            <div class="modelo-marcas mt-2" data-tipo="{{ $t }}">
                                @foreach ($grupos['texto'] + $grupos['imagens'] as $chave => $campo)
                                    <div><code>{{ '${'.$chave.'}' }}</code> <span class="text-muted">{{ $campo['nome'] }}</span></div>
                                @endforeach
                                @if ($grupos['linha'])
                                    <div><code>{{ '${tabela_notas}' }}</code> <span class="text-muted">Tabela de notas completa</span></div>
                                    @foreach ($grupos['linha'] as $chave => $campo)
                                        <div><code>{{ '${'.$chave.'}' }}</code> <span class="text-muted">{{ $campo['nome'] }} (a linha da tabela repete-se)</span></div>
                                    @endforeach
                                @endif
                            </div>
                        @endforeach
                    </details>
                </div>
            </div></div>

            <button class="btn btn-primary">Criar modelo</button>
            <a href="{{ route('modelos-documentos.index') }}" class="btn btn-link">Cancelar</a>
        </form>
    </div>
    <script>
        (() => {
            const f = document.getElementById('novoModelo'), $ = (id) => document.getElementById(id);
            const exemplo = {{ Js::from(route('modelos-documentos.exemplo-word', 'TIPO')) }};
            const l = $('largura_mm'), a = $('altura_mm'), folha = $('folha');
            const medidas = () => { if (folha.value) [l.value, a.value] = folha.value.split('x'); };
            const porMedidas = () => { const v = `${l.value}x${a.value}`; folha.value = [...folha.options].some((o) => o.value === v) ? v : ''; };
            const tipo = (inicio) => {
                const t = $('tipo').value;
                if (!inicio) f.elements.origem.value = ['cartao', 'certificado'].includes(t) ? 'imagem' : 'word';
                if (!inicio || !l.value) { folha.value = t === 'cartao' ? '85.6x54' : '210x297'; medidas(); } else porMedidas();
                $('exemploWord').href = exemplo.replace('TIPO', t);
                document.querySelectorAll('.modelo-marcas').forEach((m) => { m.hidden = m.dataset.tipo !== t; });
                origem();
            };
            const origem = () => {
                const o = f.elements.origem.value;
                document.querySelectorAll('[data-origem]').forEach((b) => { b.hidden = !b.dataset.origem.split(' ').includes(o); });
                $('word').required = o === 'word';
            };
            folha.addEventListener('change', medidas);
            [l, a].forEach((i) => i.addEventListener('input', porMedidas));
            $('tipo').addEventListener('change', () => tipo(false));
            f.querySelectorAll('[name=origem]').forEach((r) => r.addEventListener('change', origem));
            f.addEventListener('submit', (e) => {
                const grande = [...f.querySelectorAll('input[type=file]')].find((i) => i.files[0]?.size > f.dataset.limite * 1048576);
                if (grande) { e.preventDefault(); alert(`“${grande.files[0].name}” passa de ${f.dataset.limite} MB. Escolha um ficheiro mais pequeno.`); }
            });
            tipo(true);
        })();
    </script>
</x-app-layout>
