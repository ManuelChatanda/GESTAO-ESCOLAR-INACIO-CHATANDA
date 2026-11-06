<section class="profile-section" aria-labelledby="profile-information-title">
    <header class="profile-section-heading">
        <span class="profile-section-icon"><i class="bi bi-person-vcard"></i></span>
        <div>
            <h2 id="profile-information-title">Dados da conta</h2>
            <p>O seu nome e email usados no sistema.</p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="profile-form">
        @csrf
        @method('patch')

        <div class="mb-3">
            <label for="name" class="form-label">Nome completo</label>
            <input id="name" name="name" type="text"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name', $user->name) }}" required autocomplete="name">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email', $user->email) }}" required autocomplete="username">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div class="alert alert-warning mt-3 mb-0">
                    <div class="small mb-2">O seu email ainda não foi confirmado.</div>
                    <button form="send-verification" class="btn btn-sm btn-outline-dark" type="submit">
                        Reenviar email de confirmação
                    </button>
                    @if (session('status') === 'verification-link-sent')
                        <div class="small text-success mt-2" role="status">Enviámos um novo link de confirmação.</div>
                    @endif
                </div>
            @endif
        </div>

        <div class="profile-form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check2"></i> Guardar dados
            </button>
        </div>
    </form>
</section>
