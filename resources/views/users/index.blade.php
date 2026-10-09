<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Utilizadores</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Novo Utilizador
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-body">

            {{-- Filtros --}}
            <form method="GET" class="mb-3">
                <div class="row g-2">
                    <div class="col-md-4">
                        <input type="text" name="pesquisa" value="{{ request('pesquisa') }}"
                               placeholder="Pesquisar por nome ou email..."
                               class="form-control">
                    </div>
                    <div class="col-md-3">
                        <select name="perfil" class="form-select">
                            <option value="">-- Todos os perfis --</option>
                            <option value="admin" @selected(request('perfil') === 'admin')>Administrador</option>
                            <option value="direcao" @selected(request('perfil') === 'direcao')>Direção</option>
                            <option value="secretaria" @selected(request('perfil') === 'secretaria')>Secretaria</option>
                            <option value="professor" @selected(request('perfil') === 'professor')>Professor</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select name="estado" class="form-select">
                            <option value="">-- Todos os estados --</option>
                            <option value="ativo" @selected(request('estado') === 'ativo')>Ativos</option>
                            <option value="inativo" @selected(request('estado') === 'inativo')>Inativos</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-secondary w-100">
                            <i class="bi bi-search"></i> Filtrar
                        </button>
                    </div>
                </div>
            </form>

            {{-- Tabela --}}
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Perfil</th>
                            <th>Estado</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td><strong>{{ $user->name }}</strong></td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    @php
                                        $cores = [
                                            'admin' => 'danger',
                                            'direcao' => 'warning',
                                            'secretaria' => 'info',
                                            'professor' => 'success',
                                        ];
                                        $cor = $cores[$user->perfil] ?? 'secondary';
                                    @endphp
                                    <span class="badge text-bg-{{ $cor }}">
                                        {{ ucfirst($user->perfil) }}
                                    </span>
                                </td>
                                <td>
                                    @if($user->ativo)
                                        <span class="badge text-bg-success">Ativo</span>
                                    @else
                                        <span class="badge text-bg-secondary">Inativo</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('users.show', $user) }}"
                                           class="btn btn-info" title="Ver">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('users.edit', $user) }}"
                                           class="btn btn-warning" title="Editar">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST"
                                              action="{{ route('users.toggle', $user) }}"
                                              class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-secondary" title="Ativar/Inativar">
                                                <i class="bi bi-toggle-{{ $user->ativo ? 'on' : 'off' }}"></i>
                                            </button>
                                        </form>
                                        @if($user->id !== Auth::id())
                                            <form method="POST"
                                                  action="{{ route('users.destroy', $user) }}"
                                                  onsubmit="return confirm('Eliminar o utilizador {{ $user->name }}?');"
                                                  class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-danger" title="Eliminar">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Nenhum utilizador encontrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $users->links() }}
            </div>

        </div>
    </div>
</x-app-layout>