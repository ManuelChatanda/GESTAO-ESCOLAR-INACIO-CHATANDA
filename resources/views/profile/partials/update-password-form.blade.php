<section class="profile-section" aria-labelledby="profile-password-title">
    <header class="profile-section-heading">
        <span class="profile-section-icon profile-section-icon-secure"><i class="bi bi-shield-lock"></i></span>
        <div>
            <h2 id="profile-password-title">Segurança da conta</h2>
            <p>Use uma palavra-passe forte e não reutilizada.</p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="profile-form">
        @csrf
        @method('put')

        <div class="mb-3">
            <label for="update_password_current_password" class="form-label">Palavra-passe actual</label>
            <input id="update_password_current_password" name="current_password" type="password"
                   class="form-control @if ($errors->updatePassword->has('current_password')) is-invalid @endif"
                   autocomplete="current-password" required>
            @if ($errors->updatePassword->has('current_password'))
                <div class="invalid-feedback">{{ $errors->updatePassword->first('current_password') }}</div>
            @endif
        </div>

        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="update_password_password" class="form-label">Nova palavra-passe</label>
                <input id="update_password_password" name="password" type="password"
                       class="form-control @if ($errors->updatePassword->has('password')) is-invalid @endif"
                       autocomplete="new-password" required>
                @if ($errors->updatePassword->has('password'))
                    <div class="invalid-feedback">{{ $errors->updatePassword->first('password') }}</div>
                @endif
            </div>

            <div class="col-md-6 mb-3">
                <label for="update_password_password_confirmation" class="form-label">Confirmar nova palavra-passe</label>
                <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                       class="form-control" autocomplete="new-password" required>
            </div>
        </div>

        <div class="profile-form-actions">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-key"></i> Actualizar palavra-passe
            </button>
        </div>
    </form>
</section>
