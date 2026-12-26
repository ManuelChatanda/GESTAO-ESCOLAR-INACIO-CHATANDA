<?php

namespace App\Http\Controllers;

use App\Models\Matricula;
use App\Models\ModeloDocumento;
use App\Services\CodigoQr;
use App\Services\Modelos\CamposDocumento;
use App\Services\Modelos\ConversorWord;
use App\Services\Modelos\DefinicaoModelo;
use App\Services\Modelos\GeradorPdfModelo;
use App\Services\Modelos\ImagemDocumento;
use App\Services\Modelos\ModelosIniciais;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ModeloDocumentoController extends Controller
{
    public function __construct(private ImagemDocumento $imagens) {}

    public function index()
    {
        $modelos = ModeloDocumento::orderByDesc('activo')->orderBy('nome')->get()->groupBy('tipo');

        return view('modelos-documentos.index', ['modelos' => $modelos, 'tipos' => ModeloDocumento::TIPOS]);
    }

    public function create(Request $request)
    {
        $tipo = array_key_exists((string) $request->query('tipo'), ModeloDocumento::TIPOS) ? $request->query('tipo') : 'cartao';

        return view('modelos-documentos.create', [
            'tipos' => ModeloDocumento::TIPOS,
            'tipo' => $tipo,
            'limiteMb' => $this->limiteMb(),
            'marcas' => collect(ModeloDocumento::TIPOS)->map(fn ($nome, $t) => $this->campos($t))->all(),
        ]);
    }

    public function store(Request $request, ConversorWord $conversor)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'tipo' => ['required', Rule::in(array_keys(ModeloDocumento::TIPOS))],
            'origem' => ['required', Rule::in(['imagem', 'word', 'texto'])],
            'largura_mm' => ['required_unless:origem,word', 'nullable', 'numeric', 'between:30,450'],
            'altura_mm' => ['required_unless:origem,word', 'nullable', 'numeric', 'between:30,450'],
            'frente' => $this->regrasImagem(),
            'verso' => $this->regrasImagem(),
            'word' => ['required_if:origem,word', 'nullable', 'file', 'max:'.ImagemDocumento::limiteKb()],
        ], $this->mensagens(), ['nome' => 'nome do modelo', 'largura_mm' => 'largura', 'altura_mm' => 'altura', 'word' => 'documento Word']);

        $modelo = ModeloDocumento::create([
            'nome' => $dados['nome'],
            'tipo' => $dados['tipo'],
            'formato' => $dados['origem'] === 'imagem' ? 'imagem' : 'texto',
            'largura_mm' => $dados['largura_mm'] ?? 210,
            'altura_mm' => $dados['altura_mm'] ?? 297,
            'definicao' => [],
            'activo' => false,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        try {
            $avisos = [];
            if ($dados['origem'] === 'word') {
                $avisos = $this->importarWord($modelo, $request->file('word'), $conversor);
            } elseif ($dados['origem'] === 'imagem') {
                $modelo->definicao = DefinicaoModelo::normalizar(ModelosIniciais::imagem(
                    $modelo->tipo,
                    $modelo->largura_mm,
                    $modelo->altura_mm,
                    $request->hasFile('frente') ? $this->guardarImagem($modelo, $request->file('frente')) : null,
                    $request->hasFile('verso') ? $this->guardarImagem($modelo, $request->file('verso')) : null,
                ), $modelo);
            } else {
                $modelo->definicao = DefinicaoModelo::normalizar(ModelosIniciais::texto($modelo->tipo), $modelo);
            }
            $modelo->save();
        } catch (\Throwable $erro) {
            $modelo->delete(); // um ficheiro que não se consegue ler não deixa um modelo vazio na lista
            throw $erro;
        }

        return redirect()->route('modelos-documentos.edit', $modelo)
            ->with('sucesso', 'Modelo criado. Ajuste-o e guarde; depois active-o para começar a ser usado.')
            ->with('avisos', $avisos);
    }

    public function edit(ModeloDocumento $modelo)
    {
        return view('modelos-documentos.edit-'.$modelo->formato, [
            'modelo' => $modelo,
            'configuracao' => [
                'token' => csrf_token(),
                'modelo' => $modelo->only(['id', 'nome', 'tipo', 'formato', 'largura_mm', 'altura_mm', 'activo', 'definicao']),
                'campos' => $this->campos($modelo->tipo),
                'temTabela' => CamposDocumento::temTabela($modelo->tipo),
                'fontes' => GeradorPdfModelo::FONTES,
                'limiteMb' => $this->limiteMb(),
                'urls' => [
                    'guardar' => route('modelos-documentos.update', $modelo),
                    'previa' => route('modelos-documentos.previa', $modelo),
                    'enviar' => route('modelos-documentos.imagens.store', $modelo),
                    'imagem' => route('modelos-documentos.imagens.show', [$modelo, 'FICHEIRO']),
                    'logotipo' => logo_escola(),
                    'insignia' => asset('img/insignia.jpg'),
                    'qr' => CodigoQr::imagem('Exemplo'),
                ],
                'avisos' => DefinicaoModelo::marcasDesconhecidas($modelo),
            ],
        ]);
    }

    public function update(Request $request, ModeloDocumento $modelo)
    {
        $this->preencher($request, $modelo);
        if ($modelo->activo) {
            $this->exigirNomeDoAluno($modelo);
        }
        $modelo->updated_by = $request->user()->id;
        $modelo->save();
        $this->apagarImagensSemUso($modelo);

        return response()->json(['ok' => true, 'avisos' => DefinicaoModelo::marcasDesconhecidas($modelo)]);
    }

    /** PDF do que está no ecrã, mesmo antes de guardar. */
    public function previa(Request $request, ModeloDocumento $modelo, GeradorPdfModelo $gerador)
    {
        if ($request->filled('definicao')) {
            $this->preencher($request, $modelo);
        }
        $matricula = $request->filled('aluno')
            ? Matricula::whereHas('aluno', fn ($q) => $q
                ->where('numero_matricula', $request->input('aluno'))
                ->orWhere('nome_completo', 'like', '%'.$request->input('aluno').'%'))->latest('id')->first()
            : null;
        if ($request->filled('aluno') && ! $matricula) {
            throw ValidationException::withMessages(['aluno' => 'Não há nenhum aluno matriculado com esse nome ou número.']);
        }

        $dados = $matricula
            ? app(DocumentoEscolarController::class)->dadosDoModelo($modelo->tipo, $matricula)
            : CamposDocumento::exemplo($modelo->tipo);

        return response($gerador->gerar($modelo, $dados, previa: true)->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="pre-visualizacao.pdf"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function estado(Request $request, ModeloDocumento $modelo)
    {
        if ($request->boolean('activo')) {
            $this->exigirNomeDoAluno($modelo);
            $modelo->activar();

            return back()->with('sucesso', "O modelo “{$modelo->nome}” está em uso.");
        }
        $modelo->update(['activo' => false]);

        return back()->with('sucesso', $modelo->tipo === 'outro'
            ? "O modelo “{$modelo->nome}” deixou de estar disponível."
            : "O modelo “{$modelo->nome}” deixou de ser usado. Volta a sair o desenho de origem do sistema.");
    }

    public function duplicar(Request $request, ModeloDocumento $modelo)
    {
        $copia = $modelo->replicate(['activo']);
        $copia->fill([
            'nome' => mb_substr($modelo->nome, 0, 110).' (cópia)',
            'activo' => false,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ])->save();

        $disco = Storage::disk('local');
        foreach (DefinicaoModelo::ficheiros($modelo->definicao) as $ficheiro) {
            if ($disco->exists($modelo->pasta().'/'.$ficheiro)) {
                $disco->copy($modelo->pasta().'/'.$ficheiro, $copia->pasta().'/'.$ficheiro);
            }
        }

        return redirect()->route('modelos-documentos.edit', $copia)->with('sucesso', 'Cópia criada. O modelo original não foi alterado.');
    }

    public function destroy(ModeloDocumento $modelo)
    {
        $modelo->delete();

        return redirect()->route('modelos-documentos.index')->with('sucesso', "O modelo “{$modelo->nome}” foi eliminado.");
    }

    public function enviarImagem(Request $request, ModeloDocumento $modelo)
    {
        $request->validate(['imagem' => ['required', ...array_slice($this->regrasImagem(), 1)]], $this->mensagens());
        $ficheiro = $this->guardarImagem($modelo, $request->file('imagem'));
        [$w, $h] = getimagesize($modelo->caminhoImagem($ficheiro));

        return response()->json(['ficheiro' => $ficheiro, 'largura' => $w, 'altura' => $h]);
    }

    public function verImagem(ModeloDocumento $modelo, string $ficheiro)
    {
        $caminho = $modelo->caminhoImagem($ficheiro);
        abort_unless($caminho !== null, 404);

        return response()->file($caminho, ['Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Troca o conteúdo de um modelo de texto por outro documento Word. */
    public function substituirWord(Request $request, ModeloDocumento $modelo, ConversorWord $conversor)
    {
        abort_unless($modelo->formato === 'texto', 404);
        $request->validate(['word' => ['required', 'file', 'max:'.ImagemDocumento::limiteKb()]], $this->mensagens());
        $avisos = $this->importarWord($modelo, $request->file('word'), $conversor);
        if ($modelo->activo) {
            $this->exigirNomeDoAluno($modelo);
        }
        $modelo->updated_by = $request->user()->id;
        $modelo->save();

        return redirect()->route('modelos-documentos.edit', $modelo)
            ->with('sucesso', 'O conteúdo foi substituído pelo do documento Word.')
            ->with('avisos', $avisos);
    }

    public function exemploWord(string $tipo)
    {
        abort_unless(array_key_exists($tipo, ModeloDocumento::TIPOS), 404);

        return response()->download(ModelosIniciais::exemploWord($tipo), "exemplo-{$tipo}.docx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    // ─── Auxiliares ───

    private function importarWord(ModeloDocumento $modelo, UploadedFile $ficheiro, ConversorWord $conversor): array
    {
        $r = $conversor->converter($ficheiro->getRealPath(), $modelo->tipo, Storage::disk('local')->path($modelo->pasta()));
        $modelo->largura_mm = min(450, max(30, $r['largura']));
        $modelo->altura_mm = min(450, max(30, $r['altura']));
        $modelo->definicao = DefinicaoModelo::normalizar([
            'html' => $r['html'],
            'rodape' => $r['rodape'],
            'margens' => $r['margens'],
            'fundo' => $r['fundo'],
        ], $modelo);

        return $r['avisos'];
    }

    private function preencher(Request $request, ModeloDocumento $modelo): void
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'largura_mm' => ['required', 'numeric', 'between:30,450'],
            'altura_mm' => ['required', 'numeric', 'between:30,450'],
            'definicao' => ['required', 'json', 'max:4000000'],
        ], $this->mensagens(), ['nome' => 'nome do modelo', 'largura_mm' => 'largura', 'altura_mm' => 'altura']);

        $modelo->nome = $dados['nome'];
        $modelo->largura_mm = $dados['largura_mm'];
        $modelo->altura_mm = $dados['altura_mm'];
        $modelo->definicao = DefinicaoModelo::normalizar((array) json_decode($dados['definicao'], true), $modelo);
    }

    private function exigirNomeDoAluno(ModeloDocumento $modelo): void
    {
        if (! DefinicaoModelo::identificaAluno($modelo)) {
            throw ValidationException::withMessages([
                'modelo' => 'Este modelo não tem o campo “Nome do aluno”, por isso sairia igual para todos. Junte-o antes de o usar.',
            ]);
        }
    }

    private function guardarImagem(ModeloDocumento $modelo, UploadedFile $ficheiro): string
    {
        return $this->imagens->guardar($ficheiro->getRealPath(), Storage::disk('local')->path($modelo->pasta()));
    }

    /** Só apaga as que já não se usam há mais de um dia: pode haver outro separador aberto a editar. */
    private function apagarImagensSemUso(ModeloDocumento $modelo): void
    {
        $disco = Storage::disk('local');
        $emUso = DefinicaoModelo::ficheiros($modelo->definicao);
        foreach ($disco->files($modelo->pasta()) as $caminho) {
            if (! in_array(basename($caminho), $emUso, true) && $disco->lastModified($caminho) < now()->subDay()->timestamp) {
                $disco->delete($caminho);
            }
        }
    }

    private function campos(string $tipo): array
    {
        return [
            'texto' => CamposDocumento::texto($tipo),
            'imagens' => CamposDocumento::imagens($tipo),
            'linha' => CamposDocumento::linha($tipo),
        ];
    }

    private function regrasImagem(): array
    {
        return ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:'.ImagemDocumento::limiteKb()];
    }

    private function limiteMb(): float
    {
        return round(ImagemDocumento::limiteKb() / 1024, 1);
    }

    private function mensagens(): array
    {
        $mb = str_replace('.', ',', (string) $this->limiteMb());

        return [
            'required' => 'Preencha o campo :attribute.',
            'required_if' => 'Escolha o ficheiro: :attribute.',
            'required_unless' => 'Preencha o campo :attribute.',
            'between' => 'O campo :attribute tem de estar entre :min e :max mm.',
            'numeric' => 'O campo :attribute tem de ser um número.',
            'mimes' => 'Use uma imagem JPG ou PNG.',
            '*.max' => 'O ficheiro ou texto é demasiado grande (máximo: '.$mb.' MB por ficheiro).',
            'uploaded' => 'O servidor não aceitou o ficheiro. O tamanho máximo é '.$mb.' MB.',
        ];
    }
}
