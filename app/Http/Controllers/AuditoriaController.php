<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'entidade' => ['nullable', 'string', 'max:80'],
            'acao' => ['nullable', 'in:criado,alterado,removido'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
        ]);

        $registos = Auditoria::with('user')
            ->when($filtros['entidade'] ?? null, fn ($query, $entidade) => $query->where('entidade', $entidade))
            ->when($filtros['acao'] ?? null, fn ($query, $acao) => $query->where('acao', $acao))
            ->when($filtros['user_id'] ?? null, fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($filtros['de'] ?? null, fn ($query, $data) => $query->whereDate('created_at', '>=', $data))
            ->when($filtros['ate'] ?? null, fn ($query, $data) => $query->whereDate('created_at', '<=', $data))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $entidades = Auditoria::query()->distinct()->orderBy('entidade')->pluck('entidade');
        $utilizadores = User::orderBy('name')->get(['id', 'name']);

        return view('auditoria.index', compact('registos', 'entidades', 'utilizadores'));
    }
}