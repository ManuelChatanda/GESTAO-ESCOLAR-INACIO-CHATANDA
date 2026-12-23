<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTurmaRequest;
use App\Http\Requests\UpdateTurmaRequest;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Curso;
use App\Models\Matricula;
use App\Models\Sala;
use App\Models\Turma;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

class TurmaController extends Controller
{
    // Listagem + pesquisa
    public function index(Request $request)
    {
        $query = Turma::with(['classe', 'curso', 'anoLectivo', 'sala']);

        // Só o professor vê as turmas onde lecciona.
        // Filtra pela coluna da pivô (user_id), NÃO por users.id.
        if ($request->user()->isProfessor()) {
            $userId = $request->user()->id;

            $query->whereHas('disciplinas', function ($q) use ($userId) {
                $q->where('turma_disciplina_professor.user_id', $userId);
            });
        }

        // Pesquisa agrupada para não escapar ao filtro do professor
        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;

            $query->where(function ($q) use ($termo) {
                $q->where('nome', 'like', "%{$termo}%")
                  ->orWhereHas('classe', fn ($c) => $c->where('nome', 'like', "%{$termo}%"));
            });
        }

        $turmas = $query->orderByDesc('id')->paginate(15);

        return view('turmas.index', compact('turmas'));
    }

    // Formulário de criação
    public function create()
    {
        $this->ensureDefaultCatalogs();

        $classes = Classe::with('nivelEnsino')->orderBy('ordem')->get();
        $cursos = Curso::where('ativo', true)->orderBy('nome')->get();
        $anosLectivos = AnoLectivo::orderByDesc('designacao')->get();
        $salas = Sala::where('ativo', true)->orderBy('codigo')->get();

        return view('turmas.create', compact('classes', 'cursos', 'anosLectivos', 'salas'));
    }

    protected function ensureDefaultCatalogs(): void
    {
        if (! Classe::exists()) {
            $classes = [
                ['nome' => '1ª Classe', 'ordem' => 1],
                ['nome' => '2ª Classe', 'ordem' => 2],
                ['nome' => '3ª Classe', 'ordem' => 3],
                ['nome' => '4ª Classe', 'ordem' => 4],
                ['nome' => '5ª Classe', 'ordem' => 5],
                ['nome' => '6ª Classe', 'ordem' => 6],
                ['nome' => '7ª Classe', 'ordem' => 7],
                ['nome' => '8ª Classe', 'ordem' => 8],
                ['nome' => '9ª Classe', 'ordem' => 9],
                ['nome' => '10ª Classe', 'ordem' => 10],
                ['nome' => '11ª Classe', 'ordem' => 11],
                ['nome' => '12ª Classe', 'ordem' => 12],
                ['nome' => '13ª Classe', 'ordem' => 13],
            ];

            foreach ($classes as $classe) {
                Classe::firstOrCreate(['nome' => $classe['nome']], $classe);
            }
        }

        if (! AnoLectivo::exists()) {
            $anoAtual = date('Y');
            $anoLetivo = $anoAtual.'/'.($anoAtual + 1);

            AnoLectivo::create([
                'designacao' => $anoLetivo,
                'data_inicio' => $anoAtual.'-09-01',
                'data_fim' => ($anoAtual + 1).'-07-31',
                'ativo' => true,
            ]);
        }
    }

    // Gravar nova turma
    public function store(StoreTurmaRequest $request)
    {
        $dados = $request->validated();

        $turmaExistente = Turma::where('nome', $dados['nome'])
            ->where('ano_lectivo_id', $dados['ano_lectivo_id'])
            ->first();

        if ($turmaExistente) {
            return back()
                ->withInput()
                ->withErrors(['nome' => 'Já existe uma turma com este nome neste ano lectivo.']);
        }

        $turma = Turma::create($dados);

        return redirect()
            ->route('turmas.create')
            ->with('sucesso', "Turma '{$turma->nome}' criada com sucesso!")
            ->with('ultima_turma', $turma);
    }

    // Ver detalhes
    public function show(Request $request, Turma $turma)
    {
        $this->autorizarLeituraTurma($request, $turma);
        $turma->load(['classe', 'curso', 'anoLectivo', 'sala', 'matriculas.aluno']);

        return view('turmas.show', compact('turma'));
    }

    public function listaAlunos(Request $request, Turma $turma)
    {
        $this->autorizarLeituraTurma($request, $turma);
        $turma->load(['classe', 'curso', 'anoLectivo', 'sala']);
        $matriculas = $this->matriculasAtivas($turma);

        return view('turmas.lista-alunos', compact('turma', 'matriculas'));
    }

    public function exportarListaAlunos(Request $request, Turma $turma)
    {
        $this->autorizarLeituraTurma($request, $turma);
        $turma->load(['classe', 'anoLectivo', 'sala']);
        $matriculas = $this->matriculasAtivas($turma);

        return response()->streamDownload(function () use ($turma, $matriculas) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");
            foreach ([
                ...array_map(fn ($texto) => [$texto], $this->cabecalhoInstitucionalListaAlunos()),
                [''],
                ['LISTA DA TURMA'],
                ...$this->informacoesListaAlunos($turma),
                [''],
                $this->cabecalhoListaAlunos(),
            ] as $linha) {
                fputcsv($saida, array_map(fn ($valor) => $this->textoSeguroCsv((string) $valor), $linha), ';');
            }

            foreach ($matriculas as $indice => $matricula) {
                fputcsv($saida, array_map(
                    fn ($valor) => $this->textoSeguroCsv((string) $valor),
                    $this->linhaAlunoLista($matricula, $indice + 1)
                ), ';');
            }

            if ($matriculas->isEmpty()) {
                fputcsv($saida, ['Não há alunos com matrícula ativa nesta turma.'], ';');
            }

            fclose($saida);
        }, 'lista-alunos-turma-'.$turma->id.'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportarListaAlunosExcel(Request $request, Turma $turma)
    {
        $this->autorizarLeituraTurma($request, $turma);
        $turma->load(['classe', 'anoLectivo', 'sala']);
        $matriculas = $this->matriculasAtivas($turma);
        $planilha = new Spreadsheet();
        $folha = $planilha->getActiveSheet();
        $folha->setTitle('Lista de alunos');
        foreach ($this->cabecalhoInstitucionalListaAlunos() as $indice => $texto) {
            $linha = $indice + 1;
            $folha->mergeCells('B'.$linha.':F'.$linha);
            $folha->setCellValue('B'.$linha, $texto);
        }
        $folha->getStyle('B1:F4')->getFont()->setBold(true);
        $folha->getStyle('B1:F4')->getAlignment()->setHorizontal('center');
        $folha->getRowDimension(1)->setRowHeight(48);

        $brasao = new Drawing();
        $brasao->setPath(resource_path('img/REPU.jpg'));
        $brasao->setHeight(55);
        $brasao->setCoordinates('A1');
        $brasao->setWorksheet($folha);

        foreach ($this->informacoesListaAlunos($turma) as $indice => [$rotulo, $valor]) {
            $linha = $indice + 7;
            $folha->setCellValue('A'.$linha, $rotulo);
            $folha->setCellValueExplicit('B'.$linha, $valor, DataType::TYPE_STRING);
            $folha->getStyle('A'.$linha)->getFont()->setBold(true);
        }

        $linhaTitulo = 8 + count($this->informacoesListaAlunos($turma));
        $linhaCabecalho = $linhaTitulo + 1;
        $folha->mergeCells('A'.$linhaTitulo.':F'.$linhaTitulo);
        $folha->setCellValue('A'.$linhaTitulo, 'LISTA DA TURMA');
        $folha->getStyle('A'.$linhaTitulo)->getFont()->setBold(true)->setSize(16);
        $folha->getStyle('A'.$linhaTitulo)->getAlignment()->setHorizontal('center');
        $folha->fromArray($this->cabecalhoListaAlunos(), null, 'A'.$linhaCabecalho);
        $folha->getStyle('A'.$linhaCabecalho.':F'.$linhaCabecalho)->getFont()->setBold(true);
        $folha->getStyle('A'.$linhaCabecalho.':F'.$linhaCabecalho)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFE8EEE8');
        $folha->getStyle('A'.$linhaCabecalho.':F'.$linhaCabecalho)->getAlignment()->setHorizontal('center');
        $ultimaLinha = $linhaCabecalho + max(1, $matriculas->count());
        $folha->getStyle('A'.$linhaCabecalho.':F'.$ultimaLinha)->getBorders()->getAllBorders()->setBorderStyle('thin');
        foreach (['A' => 8, 'B' => 42, 'C' => 10, 'D' => 10, 'E' => 22, 'F' => 24] as $coluna => $largura) {
            $folha->getColumnDimension($coluna)->setWidth($largura);
        }

        foreach ($matriculas as $indice => $matricula) {
            $linha = $linhaCabecalho + $indice + 1;
            foreach ($this->linhaAlunoLista($matricula, $indice + 1) as $coluna => $valor) {
                $celula = chr(ord('A') + $coluna).$linha;
                $folha->setCellValueExplicit($celula, $this->textoSeguroCsv((string) $valor), DataType::TYPE_STRING);
            }
        }

        if ($matriculas->isEmpty()) {
            $linhaVazia = $linhaCabecalho + 1;
            $folha->mergeCells('A'.$linhaVazia.':F'.$linhaVazia);
            $folha->setCellValue('A'.$linhaVazia, 'Não há alunos com matrícula ativa nesta turma.');
        }

        $escritor = new Xlsx($planilha);

        return response()->streamDownload(
            fn () => $escritor->save('php://output'),
            'lista-alunos-turma-'.$turma->id.'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function exportarListaAlunosWord(Request $request, Turma $turma)
    {
        $this->autorizarLeituraTurma($request, $turma);
        $turma->load(['classe', 'anoLectivo', 'sala']);
        $matriculas = $this->matriculasAtivas($turma);
        $documento = new PhpWord();
        $secao = $documento->addSection();
        $secao->addImage(resource_path('img/REPU.jpg'), [
            'width' => 60,
            'alignment' => Jc::CENTER,
        ]);
        foreach ($this->cabecalhoInstitucionalListaAlunos() as $texto) {
            $secao->addText($texto, ['bold' => true, 'size' => 10], ['alignment' => Jc::CENTER]);
        }
        $secao->addTextBreak();
        $secao->addText('LISTA DA TURMA', ['bold' => true, 'size' => 16, 'underline' => 'single'], ['alignment' => Jc::CENTER]);
        foreach ($this->informacoesListaAlunos($turma) as [$rotulo, $valor]) {
            $secao->addText($rotulo.': '.$valor, ['bold' => true]);
        }

        $tabela = $secao->addTable([
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMargin' => 80,
        ]);
        $tabela->addRow();
        $larguras = [700, 3500, 800, 700, 1700, 1600];
        foreach ($this->cabecalhoListaAlunos() as $indice => $cabecalho) {
            $tabela->addCell($larguras[$indice], ['bgColor' => 'E8EEE8'])->addText($cabecalho, ['bold' => true]);
        }

        if ($matriculas->isEmpty()) {
            $tabela->addRow();
            $tabela->addCell(array_sum($larguras), ['gridSpan' => count($larguras)])
                ->addText('Não há alunos com matrícula ativa nesta turma.');
        } else {
            foreach ($matriculas as $indice => $matricula) {
                $tabela->addRow();
                foreach ($this->linhaAlunoLista($matricula, $indice + 1) as $coluna => $valor) {
                    $tabela->addCell($larguras[$coluna])->addText((string) $valor);
                }
            }
        }

        $caminhoTemporario = tempnam(sys_get_temp_dir(), 'lista-alunos-');
        IOFactory::createWriter($documento, 'Word2007')->save($caminhoTemporario);

        return response()->download(
            $caminhoTemporario,
            'lista-alunos-turma-'.$turma->id.'.docx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        )->deleteFileAfterSend(true);
    }

    public function exportarListaAlunosPdf(Request $request, Turma $turma)
    {
        $this->autorizarLeituraTurma($request, $turma);
        $turma->load(['classe', 'anoLectivo', 'sala']);
        $matriculas = $this->matriculasAtivas($turma);
        $dadosTurma = array_column($this->informacoesListaAlunos($turma), 1, 0);
        $cabecalhoInstitucional = $this->cabecalhoInstitucionalListaAlunos();
        $cabecalho = $this->cabecalhoListaAlunos();
        $linhas = $matriculas->map(
            fn ($matricula, $indice) => $this->linhaAlunoLista($matricula, $indice + 1)
        );

        return Pdf::loadView('turmas.lista-alunos-pdf', compact(
            'turma',
            'matriculas',
            'dadosTurma',
            'cabecalhoInstitucional',
            'cabecalho',
            'linhas'
        ))
            ->setPaper('a4', 'portrait')
            ->download('lista-alunos-turma-'.$turma->id.'.pdf');
    }

    // Formulário de edição
    public function edit(Turma $turma)
    {
        $classes = Classe::with('nivelEnsino')->orderBy('ordem')->get();
        $cursos = Curso::where('ativo', true)->orderBy('nome')->get();
        $anosLectivos = AnoLectivo::orderByDesc('designacao')->get();
        $salas = Sala::where('ativo', true)
            ->orWhere('id', $turma->sala_id)
            ->orderBy('codigo')
            ->get();

        return view('turmas.edit', compact('turma', 'classes', 'cursos', 'anosLectivos', 'salas'));
    }

    // Gravar alterações
    public function update(UpdateTurmaRequest $request, Turma $turma)
    {
        $turma->update($request->validated());

        return redirect()
            ->route('turmas.show', $turma)
            ->with('sucesso', 'Turma atualizada com sucesso!');
    }

    // Eliminar turma
    public function destroy(Turma $turma)
    {
        if ($turma->matriculas()->where('estado', 'ativa')->count() > 0) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar uma turma com alunos matriculados. Transfere os alunos primeiro.',
            ]);
        }

        $turma->delete();

        return redirect()
            ->route('turmas.index')
            ->with('sucesso', 'Turma eliminada com sucesso!');
    }

    private function matriculasAtivas(Turma $turma)
    {
        return $turma->matriculas()
            ->with('aluno')
            ->where('ano_lectivo_id', $turma->ano_lectivo_id)
            ->where('estado', 'ativa')
            ->get()
            ->sortBy(fn ($matricula) => mb_strtolower($matricula->aluno->nome_completo))
            ->values();
    }

    private function cabecalhoListaAlunos(): array
    {
        return ['Nº', 'NOME DO ALUNO', 'IDADE', 'SEXO', 'DATA DE NASCIMENTO', 'CONTACTOS'];
    }

    private function cabecalhoInstitucionalListaAlunos(): array
    {
        return [
            'REPÚBLICA DE ANGOLA',
            'GOVERNO PROVINCIAL DE LUANDA',
            'COMISSÃO ADMINISTRATIVA DA CIDADE DE LUANDA',
            'DIRECÇÃO MUNICIPAL DA EDUCAÇÃO DE LUANDA',
        ];
    }

    private function informacoesListaAlunos(Turma $turma): array
    {
        return [
            ['CLASSE', $turma->classe?->nome ?? '—'],
            ['SALA', $turma->sala?->codigo ?? '—'],
            ['TURMA', $turma->nome],
            ['PERÍODO', $turma->turno ?? '—'],
            ['ANO LECTIVO', $turma->anoLectivo?->designacao ?? '—'],
        ];
    }

    private function linhaAlunoLista(Matricula $matricula, int $numero): array
    {
        $aluno = $matricula->aluno;

        return [
            $numero,
            $aluno->nome_completo,
            $aluno->data_nascimento?->age ?? '—',
            $aluno->sexo ? strtoupper(substr($aluno->sexo, 0, 1)) : '—',
            $aluno->data_nascimento?->format('d/m/Y') ?? '—',
            $aluno->contacto_encarregado ?? '—',
        ];
    }

    private function textoSeguroCsv(?string $valor): string
    {
        $valor = $valor ?? '';

        return preg_match('/^[=+\-@\t\r]/u', $valor) ? "'".$valor : $valor;
    }

    private function autorizarLeituraTurma(Request $request, Turma $turma): void
    {
        if ($request->user()->isProfessor()) {
            abort_unless(
                $turma->disciplinas()->wherePivot('user_id', $request->user()->id)->exists(),
                403
            );
        }
    }

    /**
     * Mostra a interface para gerir disciplinas e professores de uma turma
     */
    public function gerirDisciplinas(Turma $turma)
    {
        $turma->load(['classe.nivelEnsino', 'curso', 'anoLectivo']);

        $nivel = $turma->classe->nivelEnsino->nome ?? '';
        $isPrimario = str_contains(strtolower($nivel), 'primário') || str_contains(strtolower($nivel), 'primario');

        $query = \App\Models\Disciplina::where('classe_id', $turma->classe_id);

        if ($turma->curso_id) {
            $query->where(function ($q) use ($turma) {
                $q->whereNull('curso_id')
                    ->orWhere('curso_id', $turma->curso_id);
            });
        } else {
            $query->whereNull('curso_id');
        }

        $disciplinas = $query->orderBy('nome')->get();

        $professores = \App\Models\User::where('perfil', 'professor')
            ->where('ativo', true)
            ->orderBy('name')
            ->get();

        $associacoes = \DB::table('turma_disciplina_professor')
            ->where('turma_id', $turma->id)
            ->pluck('user_id', 'disciplina_id')
            ->toArray();

        return view('turmas.disciplinas', compact(
            'turma',
            'nivel',
            'isPrimario',
            'disciplinas',
            'professores',
            'associacoes'
        ));
    }

    /**
     * Grava as associações de disciplinas e professores de uma turma
     */
    public function guardarDisciplinas(\Illuminate\Http\Request $request, Turma $turma)
    {
        $dados = $request->validate([
            'professores' => 'array',
            'professores.*' => [
                'nullable',
                'integer',
                \Illuminate\Validation\Rule::exists('users', 'id')
                    ->where('perfil', 'professor')
                    ->where('ativo', true),
            ],
        ]);

        $disciplinasQuery = \App\Models\Disciplina::where('classe_id', $turma->classe_id);

        if ($turma->curso_id) {
            $disciplinasQuery->where(function ($query) use ($turma) {
                $query->whereNull('curso_id')
                    ->orWhere('curso_id', $turma->curso_id);
            });
        } else {
            $disciplinasQuery->whereNull('curso_id');
        }

        $disciplinasPermitidas = $disciplinasQuery->pluck('id')->all();
        $professores = $dados['professores'] ?? [];

        abort_if(
            array_diff(array_map('intval', array_keys($professores)), $disciplinasPermitidas),
            422,
            'Uma ou mais disciplinas não pertencem à classe ou ao curso desta turma.'
        );

        \DB::transaction(function () use ($turma, $professores) {
            \DB::table('turma_disciplina_professor')
                ->where('turma_id', $turma->id)
                ->delete();

            foreach ($professores as $disciplinaId => $userId) {
                \DB::table('turma_disciplina_professor')->insert([
                    'turma_id' => $turma->id,
                    'disciplina_id' => $disciplinaId,
                    'user_id' => $userId ?: null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $total = count($professores);

        return redirect()
            ->route('turmas.disciplinas', $turma)
            ->with('sucesso', "{$total} disciplinas associadas com sucesso!");
    }
}