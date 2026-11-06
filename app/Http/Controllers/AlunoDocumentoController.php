<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\AlunoDocumento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AlunoDocumentoController extends Controller
{
    private const TIPOS = [
        'bi' => 'Bilhete de Identidade',
        'certidao' => 'Certidão de nascimento',
        'fotografia' => 'Fotografia',
        'certificado' => 'Certificado',
        'declaracao' => 'Declaração',
        'outro' => 'Outro documento',
    ];

    public function index(Aluno $aluno)
    {
        $documentos = $aluno->documentos()->with('enviadoPor')->latest()->get();

        return view('alunos.documentos', [
            'aluno' => $aluno,
            'documentos' => $documentos,
            'tipos' => self::TIPOS,
        ]);
    }

    public function store(Request $request, Aluno $aluno)
    {
        $dados = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(self::TIPOS))],
            'titulo' => ['required', 'string', 'max:150'],
            'ficheiro' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,doc,docx'],
            'observacao' => ['nullable', 'string', 'max:500'],
        ]);

        $ficheiro = $dados['ficheiro'];
        $caminho = $ficheiro->store('documentos-alunos/' . $aluno->id, 'local');
        abort_if($caminho === false, 500, 'Não foi possível guardar o documento.');

        $aluno->documentos()->create([
            'user_id' => $request->user()->id,
            'tipo' => $dados['tipo'],
            'titulo' => $dados['titulo'],
            'nome_original' => $ficheiro->getClientOriginalName(),
            'caminho' => $caminho,
            'mime_type' => $ficheiro->getMimeType(),
            'tamanho' => $ficheiro->getSize(),
            'observacao' => $dados['observacao'] ?? null,
        ]);

        return redirect()->route('alunos.documentos.index', $aluno)->with('sucesso', 'Documento guardado na ficha do aluno.');
    }

    public function download(Aluno $aluno, AlunoDocumento $documento)
    {
        abort_unless($documento->aluno_id === $aluno->id, 404);
        abort_unless(Storage::disk('local')->exists($documento->caminho), 404, 'O ficheiro já não existe no armazenamento.');

        return Storage::disk('local')->download($documento->caminho, $documento->nome_original);
    }

    public function destroy(Aluno $aluno, AlunoDocumento $documento)
    {
        abort_unless($documento->aluno_id === $aluno->id, 404);

        if (Storage::disk('local')->exists($documento->caminho)) {
            abort_unless(Storage::disk('local')->delete($documento->caminho), 500, 'Não foi possível remover o ficheiro.');
        }

        $documento->delete();

        return redirect()->route('alunos.documentos.index', $aluno)->with('sucesso', 'Documento removido.');
    }
}
