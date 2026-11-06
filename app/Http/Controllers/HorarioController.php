<?php

namespace App\Http\Controllers;

use App\Models\Horario;
use App\Models\Sala;
use App\Models\Turma;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HorarioController extends Controller
{
    private const DIAS = [
        1 => 'Segunda-feira',
        2 => 'Terça-feira',
        3 => 'Quarta-feira',
        4 => 'Quinta-feira',
        5 => 'Sexta-feira',
        6 => 'Sábado',
    ];

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
        ]);
        $utilizador = $request->user();
        $turmasQuery = Turma::with(['classe', 'anoLectivo'])->orderBy('nome');

        if ($utilizador->isProfessor()) {
            $turmasQuery->whereHas('disciplinas', function ($query) use ($utilizador) {
                $query->where('turma_disciplina_professor.user_id', $utilizador->id);
            });
        }

        $turmas = $turmasQuery->get();
        $horariosQuery = Horario::with(['turma.classe', 'turma.anoLectivo', 'disciplina', 'professor', 'sala'])
            ->when(isset($filtros['turma_id']), fn ($query) => $query->where('turma_id', $filtros['turma_id']))
            ->when($utilizador->isProfessor(), fn ($query) => $query->where('user_id', $utilizador->id))
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio');

        return view('horarios.index', [
            'horarios' => $horariosQuery->get(),
            'turmas' => $turmas,
            'disciplinas' => collect(),
            'professores' => User::where('perfil', 'professor')->where('ativo', true)->orderBy('name')->get(),
            'salas' => Sala::where('ativo', true)->orderBy('codigo')->get(),
            'dias' => self::DIAS,
            'podeGerir' => in_array($utilizador->perfil, ['admin', 'direcao'], true),
        ]);
    }

    public function disciplinas(Turma $turma, Request $request)
    {
        if ($request->user()->isProfessor()) {
            return $turma->disciplinas()
                ->wherePivot('user_id', $request->user()->id)
                ->orderBy('nome')
                ->get(['disciplinas.id', 'disciplinas.nome']);
        }

        return $turma->disciplinas()->orderBy('nome')->get(['disciplinas.id', 'disciplinas.nome']);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
            'disciplina_id' => ['required', 'integer', 'exists:disciplinas,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'sala_id' => ['required', 'integer', 'exists:salas,id'],
            'dia_semana' => ['required', 'integer', 'between:1,6'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fim' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ]);

        DB::transaction(function () use ($dados) {
            $turma = Turma::whereKey($dados['turma_id'])->lockForUpdate()->firstOrFail();
            $professor = User::whereKey($dados['user_id'])->lockForUpdate()->firstOrFail();
            $sala = Sala::whereKey($dados['sala_id'])->lockForUpdate()->firstOrFail();

            if ($professor->perfil !== 'professor' || ! $professor->ativo) {
                throw ValidationException::withMessages([
                    'user_id' => 'Seleccione um professor activo.',
                ]);
            }
            if (! $turma->disciplinas()
                    ->whereKey($dados['disciplina_id'])
                    ->wherePivot('user_id', $professor->id)
                    ->exists()) {
                throw ValidationException::withMessages([
                    'user_id' => 'O professor seleccionado não está atribuído a esta disciplina e turma.',
                ]);
            }
            if (! $sala->ativo) {
                throw ValidationException::withMessages([
                    'sala_id' => 'A sala seleccionada está inactiva.',
                ]);
            }

            $conflito = Horario::query()
                ->where('dia_semana', $dados['dia_semana'])
                ->where('hora_inicio', '<', $dados['hora_fim'])
                ->where('hora_fim', '>', $dados['hora_inicio'])
                ->where(function ($query) use ($dados) {
                    $query->where('turma_id', $dados['turma_id'])
                        ->orWhere('user_id', $dados['user_id'])
                        ->orWhere('sala_id', $dados['sala_id']);
                })
                ->exists();

            if ($conflito) {
                throw ValidationException::withMessages([
                    'hora_inicio' => 'Há conflito de horário: a turma, o professor ou a sala já está ocupada nesse período.',
                ]);
            }

            Horario::create($dados);
        });

        return redirect()->route('horarios.index')->with('sucesso', 'Aula adicionada ao horário.');
    }

    public function destroy(Horario $horario)
    {
        $horario->delete();

        return redirect()->route('horarios.index')->with('sucesso', 'Aula removida do horário.');
    }
}
