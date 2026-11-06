<section class="profile-section" aria-labelledby="profile-delete-title">
    <header class="profile-section-heading">
        <span class="profile-section-icon profile-section-icon-danger"><i class="bi bi-exclamation-triangle"></i></span>
        <div>
            <h2 id="profile-delete-title">Eliminar conta</h2>
            <p>Esta acção encerra o seu acesso ao sistema e não pode ser desfeita.</p>
        </div>
    </header>

    <button type="button" class="btn btn-outline-danger"
            data-bs-toggle="modal" data-bs-target="#confirm-user-deletion">
        <i class="bi bi-person-x"></i> Solicitar eliminação da minha conta
    </button>

    <div class="modal fade" id="confirm-user-deletion" tabindex="-1"
         aria-labelledby="confirm-user-deletion-title" aria-describedby="confirm-user-deletion-description"
         aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="post" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('delete')

                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="confirm-user-deletion-title">Confirmar eliminação da conta</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <p id="confirm-user-deletion-description">
                            A eliminação é permanente. Introduza a sua palavra-passe para confirmar.
                        </p>
                        <label for="delete-account-password" class="form-label">Palavra-passe actual</label>
                        <input id="delete-account-password" name="password" type="password"
                               class="form-control @if ($errors->userDeletion->has('password')) is-invalid @endif"
                               autocomplete="current-password" required>
                        @if ($errors->userDeletion->has('password'))
                            <div class="invalid-feedback d-block">{{ $errors->userDeletion->first('password') }}</div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Eliminar permanentemente</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($errors->userDeletion->has('password'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('confirm-user-deletion')).show();
            });
        </script>
    @endif
</section>
