<?php

namespace App\Http\Controllers;

use App\Models\AvaliacaoContinua;
use App\Models\Disciplina;
use App\Models\Matricula;
use App\Models\Nota;
use App\Models\PautaFechamento;
use App\Models\ResultadoAnual;
use App\Models\Turma;
use App\Services\CalculadoraNotas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AvaliacaoContinuaController extends Controller
{
    private const PERIODOS = ['1_trimestre', '2_trimestre', '3_trimestre'];

    public function index(Request $request, CalculadoraNotas $calculadora)
    {
        $request->validate([
            'turma_id'      => ['nullable', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['nullable', 'integer', 'exists:disciplinas,id'],
            'periodo'       => ['nullable', Rule::in(self::PERIODOS)],
            'matricula_id'  => ['nullable', 'integer', 'exists:matriculas,id'],
        ]);

        $utilizador = $request->user();
        $turmasQuery = Turma::with(['classe.nivelEnsino', 'anoLectivo'])->orderBy('nome');

        if ($utilizador->isProfessor()) {
            $turmasQuery->whereHas('disciplinas', function ($q) use ($utilizador) {
                $q->where('turma_disciplina_professor.user_id', $utilizador->id);
            });
        }

        $turmas = $turmasQuery->get();
        $turmaSelecionada = null;
        $disciplinas = collect();
        $matriculas = collect();
        $avaliacoesPorMatricula = collect();
        $macPorMatricula = collect();
        $pautaBloqueada = false;
        $criterios = null;

        if ($request->filled('turma_id')) {
            $turmaSelecionada = (clone $turmasQuery)->whereKey($request->integer('turma_id'))->firstOrFail();
            $criterios = $calculadora->criterios(
                $turmaSelecionada->classe->nivelEnsino->nome ?? null,
                $turmaSelecionada->classe->ordem ? (int) $turmaSelecionada->classe->ordem : null
            );

            if ($utilizador->isProfessor()) {
                $disciplinas = $turmaSelecionada->disciplinas()
                    ->wherePivot('user_id', $utilizador->id)
                    ->orderBy('nome')
                    ->get();
            } else {
                $disciplinas = $this->disciplinasCurriculares($turmaSelecionada)->orderBy('nome')->get();
            }

            if ($request->filled('disciplina_id') && $request->filled('periodo')) {
                abort_unless($disciplinas->contains('id', $request->integer('disciplina_id')), 403);

                $periodo = (string) $request->input('periodo');
                $disciplinaId = $request->integer('disciplina_id');

                $matriculas = Matricula::with('aluno')
                    ->where('turma_id', $turmaSelecionada->id)
                    ->where('ano_lectivo_id', $turmaSelecionada->ano_lectivo_id)
                    ->where('estado', 'ativa')
                    ->porNomeDoAluno()
                    ->get();

                if ($request->filled('matricula_id')) {
                    $matriculaId = $request->integer('matricula_id');
                    abort_unless($matriculas->contains('id', $matriculaId), 404);
                    $matriculas = $matriculas->where('id', $matriculaId)->values();
                }

                $avaliacoesPorMatricula = AvaliacaoContinua::whereIn('matricula_id', $matriculas->pluck('id'))
                    ->where('disciplina_id', $disciplinaId)
                    ->where('periodo', $periodo)
                    ->orderBy('data_avaliacao')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('matricula_id');

                $macPorMatricula = Nota::whereIn('matricula_id', $matriculas->pluck('id'))
                    ->where('disciplina_id', $disciplinaId)
                    ->where('periodo', $periodo)
                    ->pluck('mac', 'matricula_id');

                $pautaBloqueada = PautaFechamento::where('turma_id', $turmaSelecionada->id)
                    ->where('disciplina_id', $disciplinaId)
                    ->where('periodo', $periodo)
                    ->where('bloqueado', true)
                    ->exists();
            }
        }

        return view('avaliacoes.index', compact(
            'turmas', 'turmaSelecionada', 'disciplinas', 'matriculas',
            'avaliacoesPorMatricula', 'macPorMatricula', 'pautaBloqueada', 'criterios'
        ));
    }

    public function store(Request $request)
    {
        // Removemos o 'peso' das regras de validação
        $dados = $request->validate([
            'matricula_id'   => ['required', 'integer', 'exists:matriculas,id'],
            'disciplina_id'  => ['required', 'integer', 'exists:disciplinas,id'],
            'periodo'        => ['required', Rule::in(self::PERIODOS)],
            'descricao'      => ['required', 'string', 'max:150'],
            'tipo'           => ['required', Rule::in(['ficha','trabalho_casa','trabalho_grupo','participacao','oral','pratico','outro'])],
            'data_avaliacao' => ['required', 'date', 'before_or_equal:today'],
            'nota'           => ['required', 'numeric', 'min:0', 'max:20'],
            'observacao'     => ['nullable', 'string', 'max:500'],
        ]);

        $matricula  = Matricula::with('turma.classe.nivelEnsino')->findOrFail($dados['matricula_id']);
        $utilizador = $request->user();

        // O MAC tem de respeitar a escala da classe (0–20, ou 1–10 no Ensino Primário).
        $criterios = $this->criterios($matricula);
        $request->validate(['nota' => ['numeric', "between:{$criterios['minimo']},{$criterios['maximo']}"]]);

        if ($utilizador->isProfessor()) {
            abort_unless(
                $matricula->turma->disciplinas()
                    ->whereKey($dados['disciplina_id'])
                    ->wherePivot('user_id', $utilizador->id)
                    ->exists(),
                403
            );
        }

        $bloqueada = PautaFechamento::where('turma_id', $matricula->turma_id)
            ->where('disciplina_id', $dados['disciplina_id'])
            ->where('periodo', (string) $dados['periodo'])
            ->where('bloqueado', true)
            ->exists();
        abort_if($bloqueada, 422, 'Esta pauta está fechada. Não é possível adicionar avaliações.');

        $dados['ano_lectivo_id'] = $matricula->ano_lectivo_id;
        $dados['lancado_por']    = $utilizador->id;
        $dados['peso']           = 1; // Forçamos o peso 1 na base de dados para segurança, mas é ignorado na conta

        AvaliacaoContinua::create($dados);

        $this->sincronizarMac(
            $matricula->id,
            (int) $dados['disciplina_id'],
            (string) $dados['periodo'],
            (int) $matricula->ano_lectivo_id
        );

        return back()->with('sucesso', 'Avaliação registada e MAC atualizado.');
    }

    public function destroy(Request $request, AvaliacaoContinua $avaliacao)
    {
        $utilizador = $request->user();
        abort_unless($utilizador->isDirecao() || $utilizador->isProfessor(), 403);

        $turma = Matricula::with('turma')->findOrFail($avaliacao->matricula_id)->turma;

        if ($utilizador->isProfessor()) {
            abort_unless(
                $turma->disciplinas()
                    ->whereKey($avaliacao->disciplina_id)
                    ->wherePivot('user_id', $utilizador->id)
                    ->exists(),
                403
            );
        }

        abort_if($avaliacao->bloqueado, 422, 'Esta avaliação está bloqueada.');
        abort_if(
            PautaFechamento::where('turma_id', $turma->id)
                ->where('disciplina_id', $avaliacao->disciplina_id)
                ->where('periodo', $avaliacao->periodo)
                ->where('bloqueado', true)
                ->exists(),
            422,
            'Esta pauta está fechada. Não é possível remover avaliações.'
        );

        $matriculaId  = (int) $avaliacao->matricula_id;
        $disciplinaId = (int) $avaliacao->disciplina_id;
        $periodo      = (string) $avaliacao->periodo;
        $anoLectivoId = (int) $avaliacao->ano_lectivo_id;

        $avaliacao->delete();

        $this->sincronizarMac($matriculaId, $disciplinaId, $periodo, $anoLectivoId);

        return back()->with('sucesso', 'Avaliação removida e MAC atualizado.');
    }

    private function sincronizarMac(int $matriculaId, int $disciplinaId, string $periodo, int $anoLectivoId): void
    {
        $avaliacoes = AvaliacaoContinua::where('matricula_id', $matriculaId)
            ->where('disciplina_id', $disciplinaId)
            ->where('periodo', $periodo)
            ->get();

        $nota = Nota::firstOrNew([
            'matricula_id'  => $matriculaId,
            'disciplina_id' => $disciplinaId,
            'periodo'       => $periodo,
        ]);

        if ($avaliacoes->isEmpty()) {
            $nota->mac = null;
        } else {
            // Média Simples em vez de Ponderada
            $nota->mac = round($avaliacoes->avg('nota'));
        }

        $nota->ano_lectivo_id = $anoLectivoId;

        $criterios = $this->criterios(Matricula::with('turma.classe.nivelEnsino')->findOrFail($matriculaId));

        if (! $criterios['qualitativo']) {
            $calculadora = app(CalculadoraNotas::class);
            $media = $calculadora->mediaPeriodo(
                $nota->mac === null ? null : (float) $nota->mac,
                $nota->prova_professor === null ? null : (float) $nota->prova_professor,
                $nota->prova_trimestral === null ? null : (float) $nota->prova_trimestral
            );
            $nota->media_final = $media;
            $nota->situacao = $calculadora->situacao($media, $criterios['aprovacao']);
            $nota->classificacao_qualitativa = $calculadora->classificacao($media, $criterios['primario']);
        }

        $nota->save();

        if ($nota->wasChanged()) {
            ResultadoAnual::anularConfirmacao($matriculaId);
        }
    }

    private function criterios(Matricula $matricula): array
    {
        $classe = $matricula->turma?->classe;

        return app(CalculadoraNotas::class)->criterios(
            $classe?->nivelEnsino?->nome,
            $classe?->ordem === null ? null : (int) $classe->ordem
        );
    }

    private function disciplinasCurriculares(Turma $turma)
    {
        $q = Disciplina::where('classe_id', $turma->classe_id);

        if ($turma->curso_id) {
            $q->where(fn ($x) => $x->whereNull('curso_id')->orWhere('curso_id', $turma->curso_id));
        } else {
            $q->whereNull('curso_id');
        }

        return $q;
    }
}