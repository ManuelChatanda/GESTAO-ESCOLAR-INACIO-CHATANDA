<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Utilizador: {{ $user->name }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('users.edit', $user) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Editar
            </a>
            <a href="{{ route('users.index') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Nome</p>
                    <p class="fw-bold mb-0">{{ $user->name }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Email</p>
                    <p class="fw-bold mb-0">{{ $user->email }}</p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Perfil</p>
                    <p class="fw-bold mb-0">
                        @php
                            $cores = [
                                'admin' => 'danger',
                                'direcao' => 'warning',
                                'secretaria' => 'info',
                                'professor' => 'success',
                            ];
                            $cor = $cores[$user->perfil] ?? 'secondary';
                        @endphp
                        <span class="badge text-bg-{{ $cor }}">{{ ucfirst($user->perfil) }}</span>
                    </p>
                </div>
                <div class="col-md-3">
                    <p class="text-muted small mb-0">Estado</p>
                    <p class="fw-bold mb-0">
                        @if($user->ativo)
                            <span class="badge text-bg-success">Ativo</span>
                        @else
                            <span class="badge text-bg-secondary">Inativo</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Turmas atribuídas --}}
    <div class="card mb-3">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-building"></i> Turmas e Disciplinas Atribuídas</h5>
        </div>
        <div class="card-body">
            @if ($user->turmas->count() > 0)
                <div class="table-responsive">
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>Turma</th>
                                <th>Disciplina</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($user->turmas as $turma)
                                <tr>
                                    <td>{{ $turma->nome }}</td>
                                    <td>
                                        @php
                                            $disc = \App\Models\Disciplina::find($turma->pivot->disciplina_id);
                                        @endphp
                                        {{ $disc->nome ?? '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted text-center py-3 mb-0">Este utilizador não tem turmas atribuídas.</p>
            @endif
        </div>
    </div>
</x-app-layout>