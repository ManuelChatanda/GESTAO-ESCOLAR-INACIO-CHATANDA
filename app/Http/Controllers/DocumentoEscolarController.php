<?php

namespace App\Http\Controllers;

use App\Models\AlunoDocumento;
use App\Models\Configuracao;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Nota;
use App\Models\Presenca;
use App\Models\ResultadoAnual;
use App\Models\ValorTaxaPorClasse;
use App\Services\CalculadoraNotas;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DocumentoEscolarController extends Controller
{
    private const PERIODOS = [
        '1_trimestre' => '1.º Trimestre',
        '2_trimestre' => '2.º Trimestre',
        '3_trimestre' => '3.º Trimestre',
    ];

    /**
     * ✅ Janela de tolerância (minutos) para reutilizar uma emissão recente.
     * Evita criar cobrança duplicada quando o utilizador faz F5 na aba do PDF.
     */
    private const JANELA_TOLERANCIA_MINUTOS = 5;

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
            // ✅ Eager loading dos documentos para evitar N+1 na view
            'mensalidades' => fn ($q) => $q->whereIn('tipo', [
                'certificado', 'declaracao_notas', 'declaracao_simples',
                'boletim', 'cartao_estudante',
            ])->latest('id'),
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

    // ============================================================
    // 📄 DECLARAÇÃO COM NOTAS (PAGA POR EMISSÃO)
    // ============================================================
    public function declaracaoNotas(Matricula $matricula, CalculadoraNotas $calculadora)
    {
        $mensalidade = $this->validarPagamentoDocumento($matricula, 'declaracao_notas');

        $contexto = $this->contexto($matricula);
        $disciplinas = $this->disciplinasDaMatricula($matricula);
        $notas = Nota::where('matricula_id', $matricula->id)
            ->whereIn('periodo', array_keys(self::PERIODOS))
            ->whereIn('disciplina_id', $disciplinas->pluck('id'))
            ->get()
            ->groupBy('periodo')
            ->map(fn ($notasDoPeriodo) => $notasDoPeriodo->keyBy('disciplina_id'));

        return $this->pdf(
            'documentos-escolares.declaracao-notas',
            [
                ...$contexto,
                'disciplinas' => $disciplinas,
                'notas' => $notas,
                'criterios' => $this->criterios($matricula, $calculadora),
                'periodos' => self::PERIODOS,
            ],
            'declaracao-de-notas.pdf',
            'a4',
            'portrait',
            $mensalidade   // ✅ marcado como emitido só depois do PDF gerado
        );
    }

    // ============================================================
    // 📄 DECLARAÇÃO SEM NOTAS (PAGA POR EMISSÃO)
    // ============================================================
    public function declaracaoFrequencia(Matricula $matricula)
    {
        $mensalidade = $this->validarPagamentoDocumento($matricula, 'declaracao_simples');

        return $this->pdf(
            'documentos-escolares.declaracao-frequencia',
            $this->contexto($matricula),
            'declaracao-simples.pdf',
            'a4',
            'portrait',
            $mensalidade
        );
    }

    // ============================================================
    // 📜 CERTIFICADO (PAGA POR EMISSÃO)
    // ============================================================
    public function certificado(Matricula $matricula)
    {
        $mensalidade = $this->validarPagamentoDocumento($matricula, 'certificado');

        $resultado = ResultadoAnual::where('matricula_id', $matricula->id)
            ->where('confirmado', true)
            ->where('resultado', 'conclui')
            ->first();

        if (! $resultado) {
            // ⚠️ NÃO marca como emitido — o pagamento fica disponível até a conclusão ser confirmada
            return redirect()
                ->route('documentos-escolares.index', [
                    'pesquisa' => $matricula->aluno?->numero_matricula,
                ])
                ->with('erro', 'Não é possível emitir o certificado: a conclusão do curso ainda não foi confirmada pela Direcção. O pagamento (se já efectuado) fica registado e será utilizado assim que a conclusão for confirmada.');
        }

        return $this->pdf(
            'documentos-escolares.certificado',
            [
                ...$this->contexto($matricula),
                'resultado' => $resultado,
            ],
            'certificado-de-conclusao.pdf',
            'a4',
            'portrait',
            $mensalidade
        );
    }

    // ============================================================
    // 📊 BOLETIM (PAGA POR EMISSÃO)
    // ============================================================
    public function boletim(Request $request, Matricula $matricula, CalculadoraNotas $calculadora)
    {
        $mensalidade = $this->validarPagamentoDocumento($matricula, 'boletim');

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

        return $this->pdf(
            'documentos-escolares.boletim',
            [
                ...$contexto,
                'disciplinas' => $disciplinas,
                'notas' => $notas,
                'criterios' => $this->criterios($matricula, $calculadora),
                'periodoLabel' => self::PERIODOS[$dados['periodo']],
                'presencas' => $presencas,
            ],
            'boletim-escolar.pdf',
            'a4',
            'portrait',
            $mensalidade
        );
    }

    // ============================================================
    // 🪪 CARTÃO DE ESTUDANTE (PAGA POR EMISSÃO)
    // ============================================================
    public function cartao(Matricula $matricula)
    {
        $mensalidade = $this->validarPagamentoDocumento($matricula, 'cartao_estudante');

        $contexto = $this->contexto($matricula);
        $fotografia = $matricula->aluno->documentos()
            ->where('tipo', 'fotografia')
            ->where('mime_type', 'like', 'image/%')
            ->latest()
            ->first();
        $fotografiaBase64 = $this->imagemBase64($fotografia);

        return $this->pdf(
            'documentos-escolares.cartao',
            [
                ...$contexto,
                'fotografiaBase64' => $fotografiaBase64,
            ],
            'cartao-de-estudante.pdf',
            'a4',
            'landscape',
            $mensalidade
        );
    }

    // ============================================================
    // ✅ VALIDAÇÃO DE PAGAMENTO — CADA EMISSÃO É PAGA
    // ============================================================
    private function validarPagamentoDocumento(Matricula $matricula, string $tipoTaxa): ?Mensalidade
    {
        $valor = ValorTaxaPorClasse::valorPara(
            $tipoTaxa,
            $matricula->turma->classe_id,
            $matricula->ano_lectivo_id,
            0
        );

        // Documento gratuito → não exige pagamento
        if ($valor <= 0) {
            return null;
        }

        // 0) 🛡️ CORRECÇÃO 1 — Emissão recente (menos de 5 min)? → reutiliza
        //    Evita cobrança duplicada quando o utilizador faz F5 na aba do PDF
        $emissaoRecente = Mensalidade::where('matricula_id', $matricula->id)
            ->where('tipo', $tipoTaxa)
            ->whereNotNull('documento_emitido_em')
            ->where('documento_emitido_em', '>=', now()->subMinutes(self::JANELA_TOLERANCIA_MINUTOS))
            ->latest('id')
            ->first();

        if ($emissaoRecente) {
            return $emissaoRecente;
        }

        // 1) Existe pagamento PAGO mas ainda NÃO USADO?
        //    🛡️ CORRECÇÃO 2 — Só reutiliza se o pagamento foi feito dentro do ano lectivo da matrícula
        $queryPago = Mensalidade::where('matricula_id', $matricula->id)
            ->where('tipo', $tipoTaxa)
            ->where('estado', 'pago')
            ->whereNull('documento_emitido_em')
            ->latest('id');

        // Filtro por ano lectivo — pagamentos órfãos de anos anteriores não valem
        if ($matricula->anoLectivo?->data_inicio && $matricula->anoLectivo?->data_fim) {
            $queryPago->whereBetween('created_at', [
                $matricula->anoLectivo->data_inicio,
                $matricula->anoLectivo->data_fim,
            ]);
        }

        $pagoNaoUsado = $queryPago->first();

        if ($pagoNaoUsado) {
            return $pagoNaoUsado;
        }

        // 2) Existe cobrança PENDENTE? → bloqueia
        $pendente = Mensalidade::where('matricula_id', $matricula->id)
            ->where('tipo', $tipoTaxa)
            ->whereIn('estado', ['pendente', 'atrasado'])
            ->latest('id')
            ->first();

        if ($pendente) {
            throw ValidationException::withMessages([
                'documento' => sprintf(
                    '⚠️ Documento indisponível. Existe uma cobrança pendente de %s Kz (vencimento: %s). Regularize no financeiro.',
                    number_format((float) $pendente->valor, 2, ',', '.'),
                    $pendente->data_vencimento->format('d/m/Y')
                ),
            ]);
        }

        // 3) Nada → cria nova cobrança (primeira emissão OU segunda via)
        $descricoes = [
            'declaracao_notas'   => 'Taxa de Declaração (com notas)',
            'declaracao_simples' => 'Taxa de Declaração (sem notas)',
            'certificado'        => 'Taxa de Certificado',
            'cartao_estudante'   => 'Taxa de Cartão de Estudante',
            'historico'          => 'Taxa de Histórico Escolar',
            'boletim'            => 'Taxa de Boletim de Nota',
        ];

        Mensalidade::create([
            'matricula_id'    => $matricula->id,
            'mes'             => now()->month,
            'ano'             => now()->year,
            'tipo'            => $tipoTaxa,
            'origem'          => 'financeiro',
            'is_adiantamento' => false,
            'valor'           => $valor,
            'estado'          => 'pendente',
            'data_vencimento' => now()->addDays(7),
            'descricao'       => $descricoes[$tipoTaxa] ?? "Taxa de {$tipoTaxa}",
        ]);

        throw ValidationException::withMessages([
            'documento' => sprintf(
                '💰 Cobrança de %s Kz gerada no financeiro. Após o pagamento, o documento ficará disponível para impressão.',
                number_format((float) $valor, 2, ',', '.')
            ),
        ]);
    }

    // ============================================================
    // MÉTODOS PRIVADOS AUXILIARES
    // ============================================================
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

    /**
     * ✅ CORRECÇÃO 3 — Gera o PDF primeiro, marca o pagamento como emitido só depois.
     * Se o PDF falhar (fonte em falta, memória, etc.), o pagamento NÃO é consumido.
     */
    private function pdf(
        string $view,
        array $dados,
        string $ficheiro,
        string $papel = 'a4',
        string $orientacao = 'portrait',
        ?Mensalidade $mensalidade = null
    ) {
        // 1) Gera o PDF em memória — se falhar aqui, lança excepção e o pagamento fica intacto
        $pdf = Pdf::loadView($view, $dados)->setPaper($papel, $orientacao);

        // 2) Só marca como emitido depois de o PDF estar construído
        $mensalidade?->update(['documento_emitido_em' => now()]);

        // 3) Entrega o ficheiro ao utilizador
        return $pdf->download($ficheiro);
    }
}