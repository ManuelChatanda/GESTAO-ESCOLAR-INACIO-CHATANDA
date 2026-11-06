<x-app-layout>
    @php
        $perfil = match ($user->perfil) {
            'admin' => 'Administração',
            'direcao' => 'Direcção',
            'professor' => 'Professor',
            'secretaria' => 'Secretaria',
            default => ucfirst($user->perfil ?? 'Utilizador'),
        };
        $iniciais = collect(preg_split('/\s+/', trim($user->name)))
            ->filter()
            ->take(2)
            ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))
            ->implode('');
    @endphp

    <div class="profile-page">
        <header class="profile-heading">
            <div>
                <p class="profile-eyebrow"><i class="bi bi-person-gear"></i> Conta e segurança</p>
                <h1>O meu perfil</h1>
                <p class="text-muted mb-0">Actualize os seus dados de acesso e mantenha a conta protegida.</p>
            </div>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Voltar ao início
            </a>
        </header>

        @if (session('status') === 'profile-updated' || session('status') === 'password-updated')
            <div class="alert alert-success d-flex align-items-center gap-2" role="status">
                <i class="bi bi-check-circle-fill"></i>
                <span>
                    {{ session('status') === 'profile-updated' ? 'Dados do perfil actualizados.' : 'Palavra-passe actualizada.' }}
                </span>
            </div>
        @endif

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="profile-panel mb-4">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <div class="profile-panel mb-4">
                    @include('profile.partials.update-password-form')
                </div>

                <div class="profile-panel profile-danger-panel">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>

            <aside class="col-lg-4">
                <div class="profile-identity-card">
                    <div class="profile-avatar" aria-hidden="true">{{ $iniciais ?: 'U' }}</div>
                    <span class="profile-role">{{ $perfil }}</span>
                    <h2>{{ $user->name }}</h2>
                    <p class="profile-email">{{ $user->email }}</p>
                    <div class="profile-divider"></div>
                    <div class="profile-account-status {{ $user->ativo ? '' : 'profile-account-status--inactive' }}">
                        <i class="bi {{ $user->ativo ? 'bi-shield-check' : 'bi-shield-exclamation' }}"></i>
                        <span>
                            <strong>{{ $user->ativo ? 'Conta activa' : 'Conta inactiva' }}</strong>
                            <small>
                                @if ($user->perfil === 'admin')
                                    Acesso à administração e configuração do sistema.
                                @elseif ($user->perfil === 'professor')
                                    Acesso às turmas atribuídas, notas e assiduidade.
                                @elseif ($user->perfil === 'secretaria')
                                    Acesso ao cadastro, matrículas, documentos e financeiro.
                                @else
                                    As opções disponíveis dependem do perfil atribuído pela escola.
                                @endif
                            </small>
                        </span>
                    </div>
                    <p class="profile-security-note">
                        <i class="bi bi-lock"></i>
                        Não partilhe a sua palavra-passe com outras pessoas.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>
