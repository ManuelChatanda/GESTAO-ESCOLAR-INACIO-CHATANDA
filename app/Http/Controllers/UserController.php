<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query();

        // Pesquisa
        if ($request->filled('pesquisa')) {
            $termo = $request->pesquisa;
            $query->where(function ($q) use ($termo) {
                $q->where('name', 'like', "%{$termo}%")
                  ->orWhere('email', 'like', "%{$termo}%");
            });
        }

        // Filtro por perfil
        if ($request->filled('perfil')) {
            $query->where('perfil', $request->perfil);
        }

        // Filtro por estado
        if ($request->filled('estado')) {
            $query->where('ativo', $request->estado === 'ativo');
        }

        $users = $query->orderByDesc('id')->paginate(15);

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(StoreUserRequest $request)
    {
        $dados = $request->validated();
        $dados['password'] = Hash::make($dados['password']);

        $user = User::create($dados);

        return redirect()
            ->route('users.index')
            ->with('sucesso', "Utilizador '{$user->name}' criado com sucesso!");
    }

    public function show(User $user)
    {
        $user->load(['turmas', 'disciplinas']);

        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $dados = $request->validated();

        // Só atualiza a password se foi preenchida
        if (!empty($dados['password'])) {
            $dados['password'] = Hash::make($dados['password']);
        } else {
            unset($dados['password']);
        }

        $user->update($dados);

        return redirect()
            ->route('users.show', $user)
            ->with('sucesso', 'Utilizador atualizado com sucesso!');
    }

    public function destroy(User $user)
    {
        // R1: Não pode eliminar a própria conta
        if ($user->id === Auth::id()) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar a tua própria conta.',
            ]);
        }

        // R2: Não pode eliminar o último admin
        if ($user->perfil === 'admin' && User::where('perfil', 'admin')->count() <= 1) {
            return back()->withErrors([
                'erro' => 'Não podes eliminar o último administrador.',
            ]);
        }

        // R5: Verificar associações em turmas/disciplinas
        $temTurmas = $user->turmas()->count() > 0;
        $temDisciplinas = $user->disciplinas()->count() > 0;

        if ($temTurmas || $temDisciplinas) {
            return back()->withErrors([
                'erro' => 'Este utilizador tem turmas/disciplinas atribuídas. Inativa em vez de eliminar.',
            ]);
        }

        $nome = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('sucesso', "Utilizador '{$nome}' eliminado com sucesso!");
    }

    /**
     * Ativar/Inativar utilizador (toggle)
     */
    public function toggleAtivo(User $user)
    {
        // Não pode inativar a própria conta
        if ($user->id === Auth::id()) {
            return back()->withErrors([
                'erro' => 'Não podes inativar a tua própria conta.',
            ]);
        }

        $user->update(['ativo' => !$user->ativo]);

        $estado = $user->ativo ? 'ativado' : 'inativado';

        return redirect()
            ->back()
            ->with('sucesso', "Utilizador '{$user->name}' {$estado} com sucesso!");
    }
}