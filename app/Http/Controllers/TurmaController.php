<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTurmaRequest;
use App\Http\Requests\UpdateTurmaRequest;
use App\Models\AnoLectivo;
use App\Models\Classe;
use App\Models\Curso;
use App\Models\Turma;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TurmaController extends Controller
{
    // Listagem + pesquisa
    public function index(Request $request)
    {
        $query = Turma::with(['classe', 'curso', 'anoLectivo']);

        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;
            $query->where('nome', 'like', "%{$termo}%")
                  ->orWhereHas('classe', fn($q) => $q->where('nome', 'like', "%{$termo}%"));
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

        return view('turmas.create', compact('classes', 'cursos', 'anosLectivos'));
    }

    protected function ensureDefaultCatalogs(): void
    {
        if (!Classe::exists()) {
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

        if (!AnoLectivo::exists()) {
            $anoAtual = date('Y');
            $anoLetivo = $anoAtual . '/' . ($anoAtual + 1);

            AnoLectivo::create([
                'designacao' => $anoLetivo,
                'data_inicio' => $anoAtual . '-09-01',
                'data_fim' => ($anoAtual + 1) . '-07-31',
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
    public function show(Turma $turma)
    {
        $turma->load(['classe', 'curso', 'anoLectivo', 'matriculas.aluno']);

        return view('turmas.show', compact('turma'));
    }

    // Formulário de edição
    public function edit(Turma $turma)
    {
        $classes = Classe::with('nivelEnsino')->orderBy('ordem')->get();
        $cursos = Curso::where('ativo', true)->orderBy('nome')->get();
        $anosLectivos = AnoLectivo::orderByDesc('designacao')->get();

        return view('turmas.edit', compact('turma', 'classes', 'cursos', 'anosLectivos'));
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
        $request->validate([
            'professores' => 'array',
            'professores.*' => 'nullable|exists:users,id',
        ]);

        \DB::table('turma_disciplina_professor')
            ->where('turma_id', $turma->id)
            ->delete();

        $professores = $request->input('professores', []);
        $total = 0;

        foreach ($professores as $disciplinaId => $userId) {
            \DB::table('turma_disciplina_professor')->insert([
                'turma_id' => $turma->id,
                'disciplina_id' => $disciplinaId,
                'user_id' => $userId ?: null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $total++;
        }

        return redirect()
            ->route('turmas.disciplinas', $turma)
            ->with('sucesso', "{$total} disciplinas associadas com sucesso!");
    }
}