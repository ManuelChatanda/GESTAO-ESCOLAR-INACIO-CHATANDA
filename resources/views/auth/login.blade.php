<x-guest-layout>
    <div class="row g-0 min-vh-100">
        {{-- Lado esquerdo: imagem --}}
        <div class="col-lg-7 d-none d-lg-block p-0 position-relative"
             style="background: url('{{ asset('template/assets/images/login-bg.jpg') }}') center/cover no-repeat; min-height: 100vh;">
            {{-- Overlay escuro --}}
            <div class="position-absolute top-0 start-0 w-100 h-100"
                 style="background: linear-gradient(135deg, rgba(15, 23, 42, 0.75) 0%, rgba(30, 64, 175, 0.6) 100%);">
            </div>
            {{-- Conteúdo em cima da imagem --}}
            <div class="position-relative d-flex flex-column justify-content-between h-100 p-5 text-white">
                <div>
                    <img src="{{ asset('template/assets/images/tuni.png') }}"
                         alt="TANDASOFT" style="max-height: 45px;">
                </div>
                <div>
                    <h1 class="display-4 fw-bold mb-3">
                        Sistema de<br>Gestão Escolar
                    </h1>
                    <p class="fs-5 opacity-75 mb-0">
                        Gerir alunos, turmas, notas e muito mais — tudo num só lugar.
                    </p>
                </div>
                <div>
                    <small class="opacity-50">
                        &copy; {{ date('Y') }} TANDASOFT. Todos os direitos reservados.
                    </small>
                </div>
            </div>
        </div>

        {{-- Lado direito: formulário --}}
        <div class="col-lg-5 d-flex align-items-center justify-content-center bg-white p-4">
            <div style="width: 100%; max-width: 400px;">

                {{-- Logo (só aparece em mobile) --}}
                <div class="text-center mb-4 d-lg-none">
                    <img src="{{ asset('template/assets/images/tuni.png') }}"
                         alt="TANDASOFT" style="max-height: 50px;">
                </div>

                {{-- Mensagens de erro --}}
                @if (session('status'))
                    <div class="alert alert-success mb-3">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger mb-3">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $erro)
                                <li>{{ $erro }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Formulário --}}
                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    {{-- Email --}}
                    <div class="mb-3">
                        <label for="email" class="form-label fw-medium">
                            <i class="bi bi-envelope me-1"></i> Email
                        </label>
                        <input type="email"
                               name="email"
                               id="email"
                               value="{{ old('email') }}"
                               class="form-control form-control-lg"
                               placeholder="o.teu@email.com"
                               required
                               autofocus
                               autocomplete="username">
                    </div>

                    {{-- Password --}}
                    <div class="mb-3">
                        <label for="password" class="form-label fw-medium">
                            <i class="bi bi-lock me-1"></i> Password
                        </label>
                        <div class="position-relative">
                            <input type="password"
                                   name="password"
                                   id="password"
                                   class="form-control form-control-lg pe-5"
                                   placeholder="••••••••"
                                   required
                                   autocomplete="current-password">
                            <button type="button"
                                    class="btn btn-link position-absolute top-50 end-0 translate-middle-y text-muted"
                                    onclick="togglePassword()"
                                    style="text-decoration: none; border: none; background: none; padding: 0 15px;"
                                    tabindex="-1">
                                <i id="eye-icon" class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Lembrar-me + Esqueci-me --}}
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div class="form-check">
                            <input type="checkbox"
                                   name="remember"
                                   id="remember"
                                   class="form-check-input">
                            <label class="form-check-label" for="remember">
                                Lembrar-me
                            </label>
                        </div>

                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}"
                               class="text-decoration-none small">
                                Esqueceste a password?
                            </a>
                        @endif
                    </div>

                    {{-- Botão Entrar --}}
                    <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">
                        <i class="bi bi-box-arrow-in-right me-2"></i> Entrar
                    </button>

                </form>

                {{-- Rodapé --}}
                <div class="text-center text-muted small mt-4">
                    TANDASOFT &copy; {{ date('Y') }}
                </div>

            </div>
        </div>
    </div>

    {{-- Script para mostrar/ocultar password --}}
    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eye-icon');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    </script>
</x-guest-layout>