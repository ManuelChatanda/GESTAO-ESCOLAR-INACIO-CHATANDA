<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTurmaRequest;
use App\Http\Requests\UpdateTurmaRequest;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Curso;
use App\Models\Sala;
use App\Models\Turma;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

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
            fputcsv($saida, ['Nº Matrícula', 'Nome do Aluno', 'Turma', 'Sala', 'Classe', 'Ano Letivo', 'Data da Matrícula'], ';');

            foreach ($matriculas as $matricula) {
                fputcsv($saida, [
                    $matricula->aluno->numero_matricula,
                    $this->textoSeguroCsv($matricula->aluno->nome_completo),
                    $turma->nome,
                    $turma->sala?->codigo,
                    $turma->classe?->nome,
                    $turma->anoLectivo?->designacao,
                    $matricula->data_matricula?->format('d/m/Y'),
                ], ';');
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
        $folha->fromArray([
            ['Lista de alunos'],
            ['Turma', $turma->nome],
            ['Sala', $turma->sala?->codigo ?? '—'],
            ['Classe', $turma->classe?->nome ?? '—'],
            ['Ano letivo', $turma->anoLectivo?->designacao ?? '—'],
            ['Total de alunos', $matriculas->count()],
            [],
            ['Nº Matrícula', 'Nome do aluno', 'Data da matrícula'],
        ], null, 'A1');
        $folha->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $folha->getStyle('A8:C8')->getFont()->setBold(true);
        $folha->getStyle('A8:C8')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFE8EEE8');
        $folha->getColumnDimension('A')->setWidth(22);
        $folha->getColumnDimension('B')->setWidth(42);
        $folha->getColumnDimension('C')->setWidth(22);

        foreach ($matriculas as $indice => $matricula) {
            $linha = $indice + 9;
            $folha->setCellValueExplicit('A'.$linha, $this->textoSeguroCsv($matricula->aluno->numero_matricula), DataType::TYPE_STRING);
            $folha->setCellValueExplicit('B'.$linha, $this->textoSeguroCsv($matricula->aluno->nome_completo), DataType::TYPE_STRING);
            $folha->setCellValueExplicit('C'.$linha, $matricula->data_matricula?->format('d/m/Y') ?? '', DataType::TYPE_STRING);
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
        $secao->addText(config('app.name'), ['size' => 10, 'color' => '526052']);
        $secao->addTitle('Lista de alunos', 1);
        $secao->addText('Turma: '.$turma->nome.'    Classe: '.($turma->classe?->nome ?? '—'));
        $secao->addText('Sala: '.($turma->sala?->codigo ?? '—'));
        $secao->addText('Ano letivo: '.($turma->anoLectivo?->designacao ?? '—').'    Total: '.$matriculas->count());

        $tabela = $secao->addTable([
            'borderSize' => 6,
            'borderColor' => 'AEB8AE',
            'cellMargin' => 80,
        ]);
        $tabela->addRow();
        foreach (['Nº Matrícula', 'Nome do aluno', 'Data da matrícula'] as $cabecalho) {
            $tabela->addCell(3000, ['bgColor' => 'E8EEE8'])->addText($cabecalho, ['bold' => true]);
        }

        foreach ($matriculas as $matricula) {
            $tabela->addRow();
            $tabela->addCell(3000)->addText($matricula->aluno->numero_matricula);
            $tabela->addCell(5000)->addText($matricula->aluno->nome_completo);
            $tabela->addCell(3000)->addText($matricula->data_matricula?->format('d/m/Y') ?? '');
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

        return Pdf::loadView('turmas.lista-alunos-pdf', compact('turma', 'matriculas'))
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
            ->orWhereKey($turma->sala_id)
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