<?php

namespace App\Http\Controllers;

use App\Models\AlunoDocumento;
use App\Models\Configuracao;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\Presenca;
use App\Models\ResultadoAnual;
use App\Services\CalculadoraNotas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentoEscolarController extends Controller
{
    private const PERIODOS = [
        '1_trimestre' => '1.º Trimestre',
        '2_trimestre' => '2.º Trimestre',
        '3_trimestre' => '3.º Trimestre',
    ];

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'pesquisa' => ['nullable', 'string', 'max:100'],
        ]);

        $matriculas = Matricula::with([
            'aluno',
            'turma.classe',
            'anoLectivo',
            'resultadoAnual',
        ])
            ->when($filtros['pesquisa'] ?? null, function ($query, $pesquisa) {
                $query->whereHas('aluno', function ($alunos) use ($pesquisa) {
                    $alunos->where('nome_completo', 'like', "%{$pesquisa}%")
                        ->orWhere('numero_matricula', 'like', "%{$pesquisa}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('documentos-escolares.index', compact('matriculas'));
    }

    public function declaracaoNotas(Matricula $matricula, CalculadoraNotas $calculadora)
    {
        $contexto = $this->contexto($matricula);
        $disciplinas = $this->disciplinasDaMatricula($matricula);
        $notas = Nota::where('matricula_id', $matricula->id)
            ->whereIn('periodo', array_keys(self::PERIODOS))
            ->whereIn('disciplina_id', $disciplinas->pluck('id'))
            ->get()
            ->groupBy('periodo')
            ->map(fn ($notasDoPeriodo) => $notasDoPeriodo->keyBy('disciplina_id'));

        return $this->pdf('documentos-escolares.declaracao-notas', [
            ...$contexto,
            'disciplinas' => $disciplinas,
            'notas' => $notas,
            'criterios' => $this->criterios($matricula, $calculadora),
            'periodos' => self::PERIODOS,
        ], 'declaracao-de-notas.pdf');
    }

    public function declaracaoFrequencia(Matricula $matricula)
    {
        return $this->pdf(
            'documentos-escolares.declaracao-frequencia',
            $this->contexto($matricula),
            'declaracao-de-frequencia.pdf'
        );
    }

    public function certificado(Matricula $matricula)
    {
        $resultado = ResultadoAnual::where('matricula_id', $matricula->id)
            ->where('confirmado', true)
            ->where('resultado', 'conclui')
            ->first();

        abort_unless(
            $resultado,
            422,
            'O certificado só pode ser emitido depois de a conclusão do curso ser confirmada pela Direcção.'
        );

        return $this->pdf('documentos-escolares.certificado', [
            ...$this->contexto($matricula),
            'resultado' => $resultado,
        ], 'certificado-de-conclusao.pdf');
    }

    public function boletim(Request $request, Matricula $matricula, CalculadoraNotas $calculadora)
    {
        $dados = $request->validate([
            'periodo' => ['required', Rule::in(array_keys(self::PERIODOS))],
        ]);
        $contexto = $this->contexto($matricula);
        $disciplinas = $this->disciplinasDaMatricula($matricula);
        $notas = $this->notasDoPeriodo($matricula, $disciplinas, $dados['periodo']);
        $presencasQuery = Presenca::where('matricula_id', $matricula->id);
        $anoLectivo = $matricula->anoLectivo;

        if ($anoLectivo?->data_inicio && $anoLectivo?->data_fim) {
            $presencasQuery->whereBetween('data', [
                $anoLectivo->data_inicio->toDateString(),
                $anoLectivo->data_fim->toDateString(),
            ]);
        }

        $presencas = $presencasQuery->get()->countBy('estado');

        return $this->pdf('documentos-escolares.boletim', [
            ...$contexto,
            'disciplinas' => $disciplinas,
            'notas' => $notas,
            'criterios' => $this->criterios($matricula, $calculadora),
            'periodoLabel' => self::PERIODOS[$dados['periodo']],
            'presencas' => $presencas,
        ], 'boletim-escolar.pdf');
    }

    public function cartao(Matricula $matricula)
    {
        $contexto = $this->contexto($matricula);
        $fotografia = $matricula->aluno->documentos()
            ->where('tipo', 'fotografia')
            ->where('mime_type', 'like', 'image/%')
            ->latest()
            ->first();
        $fotografiaBase64 = $this->imagemBase64($fotografia);

        return $this->pdf('documentos-escolares.cartao', [
            ...$contexto,
            'fotografiaBase64' => $fotografiaBase64,
        ], 'cartao-de-estudante.pdf', 'a4', 'landscape');
    }

    private function contexto(Matricula $matricula): array
    {
        $matricula->load([
            'aluno',
            'turma.classe.nivelEnsino',
            'turma.curso',
            'anoLectivo',
        ]);
        $escola = Configuracao::first();
        $logoBase64 = null;

        if ($escola?->logo && Storage::disk('public')->exists($escola->logo)) {
            $path = Storage::disk('public')->path($escola->logo);
            $conteudo = file_get_contents($path);
            abort_if($conteudo === false, 500, 'Não foi possível ler o logótipo da escola.');
            $mime = mime_content_type($path) ?: 'image/png';
            $logoBase64 = 'data:'.$mime.';base64,'.base64_encode($conteudo);
        }

        return [
            'matricula' => $matricula,
            'aluno' => $matricula->aluno,
            'turma' => $matricula->turma,
            'anoLectivo' => $matricula->anoLectivo,
            'escola' => $escola,
            'logoBase64' => $logoBase64,
            'emitidoEm' => now(),
        ];
    }

    private function disciplinasDaMatricula(Matricula $matricula)
    {
        $turma = $matricula->turma;
        $query = Disciplina::where('classe_id', $turma->classe_id);

        if ($turma->curso_id) {
            $query->where(function ($disciplinas) use ($turma) {
                $disciplinas->whereNull('curso_id')
                    ->orWhere('curso_id', $turma->curso_id);
            });
        } else {
            $query->whereNull('curso_id');
        }

        return $query->orderBy('nome')->get();
    }

    private function notasDoPeriodo(Matricula $matricula, $disciplinas, string $periodo)
    {
        return Nota::where('matricula_id', $matricula->id)
            ->where('periodo', $periodo)
            ->whereIn('disciplina_id', $disciplinas->pluck('id'))
            ->get()
            ->keyBy('disciplina_id');
    }

    private function criterios(Matricula $matricula, CalculadoraNotas $calculadora): array
    {
        return $calculadora->criterios(
            $matricula->turma->classe?->nivelEnsino?->nome,
            $matricula->turma->classe?->ordem === null
                ? null
                : (int) $matricula->turma->classe->ordem
        );
    }

    private function imagemBase64(?AlunoDocumento $documento): ?string
    {
        if (! $documento || ! str_starts_with((string) $documento->mime_type, 'image/')) {
            return null;
        }

        $disco = Storage::disk('local');
        if (! $disco->exists($documento->caminho)) {
            return null;
        }

        $conteudo = $disco->get($documento->caminho);

        return 'data:'.$documento->mime_type.';base64,'.base64_encode($conteudo);
    }

    private function pdf(
        string $view,
        array $dados,
        string $ficheiro,
        string $papel = 'a4',
        string $orientacao = 'portrait'
    ) {
        return Pdf::loadView($view, $dados)
            ->setPaper($papel, $orientacao)
            ->download($ficheiro);
    }
}
