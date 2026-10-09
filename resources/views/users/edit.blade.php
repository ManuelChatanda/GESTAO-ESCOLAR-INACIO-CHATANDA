<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Editar Utilizador: {{ $user->name }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('users.show', $user) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Corrige os seguintes erros:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('users.update', $user) }}">
                @csrf
                @method('PUT')

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nome <span class="text-danger">*</span></label>
                        <input type="text" name="name"
                               value="{{ old('name', $user->name) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email"
                               value="{{ old('email', $user->email) }}"
                               class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nova Password <small class="text-muted">(deixa vazio para manter)</small></label>
                        <input type="password" name="password"
                               class="form-control" minlength="6">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Confirmar Nova Password</label>
                        <input type="password" name="password_confirmation"
                               class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Perfil <span class="text-danger">*</span></label>
                        <select name="perfil" class="form-select" required>
                            <option value="admin" @selected(old('perfil', $user->perfil) === 'admin')>Administrador</option>
                            <option value="direcao" @selected(old('perfil', $user->perfil) === 'direcao')>Direção</option>
                            <option value="secretaria" @selected(old('perfil', $user->perfil) === 'secretaria')>Secretaria</option>
                            <option value="professor" @selected(old('perfil', $user->perfil) === 'professor')>Professor</option>
                        </select>
                    </div>

                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check">
                            <input type="checkbox" name="ativo" value="1" id="ativo"
                                   class="form-check-input" @checked(old('ativo', $user->ativo))>
                            <label class="form-check-label" for="ativo">
                                Utilizador ativo
                            </label>
                        </div>
                    </div>

                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Alterações
                    </button>
                    <a href="{{ route('users.show', $user) }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>