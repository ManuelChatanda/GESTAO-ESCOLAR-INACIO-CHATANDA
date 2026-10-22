<x-guest-layout>
    <style>
        .login-panel {
            width: 100%;
            max-width: 400px;
        }

        .login-title {
            color: #172554;
            font-size: 1.85rem;
            font-weight: 700;
            letter-spacing: -.04em;
        }

        .login-subtitle {
            color: #64748b;
            font-size: .95rem;
        }

        .login-panel .form-control {
            border-color: #dbe2ea;
            border-radius: 10px;
            min-height: 52px;
        }

        .login-panel .form-control:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 .22rem rgba(37, 99, 235, .14);
        }

        .login-submit {
            min-height: 52px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            box-shadow: 0 8px 18px rgba(37, 99, 235, .22);
            font-weight: 600;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .login-submit:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            box-shadow: 0 10px 22px rgba(37, 99, 235, .28);
            transform: translateY(-1px);
        }

        .login-submit:focus-visible {
            outline: 3px solid rgba(37, 99, 235, .3);
            outline-offset: 3px;
        }

        @media (max-width: 991.98px) {
            .login-title {
                font-size: 1.65rem;
            }
        }
    </style>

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
            <div class="login-panel">

                {{-- Logo (só aparece em mobile) --}}
                <div class="text-center mb-4 d-lg-none">
                    <img src="{{ asset('template/assets/images/tuni.png') }}"
                         alt="TANDASOFT" style="max-height: 50px;">
                </div>

                {{-- ✅ NOVO: AVISO DE LICENÇA EXPIRADA --}}
                @if (session('erro_licenca'))
                    <div class="alert alert-danger text-center border-2 border-danger mb-4">
                        <i class="bi bi-exclamation-triangle-fill fs-4 d-block mb-2"></i>
                        <strong>{{ session('erro_licenca') }}</strong>
                        <hr class="my-2">
                        <small class="text-muted d-block mb-2">Apenas o Administrador do Sistema pode renovar.</small>
                        <a href="{{ route('renovar.form') }}" class="btn btn-sm btn-dark fw-bold w-100">
                            <i class="bi bi-shield-lock me-1"></i> Renovar Licença (Admin)
                        </a>
                    </div>
                @endif

                {{-- ✅ NOVO: AVISO DE SUCESSO APÓS RENOVAÇÃO --}}
                @if (session('sucesso'))
                    <div class="alert alert-success text-center mb-4">
                        <i class="bi bi-check-circle-fill me-1"></i> {{ session('sucesso') }}
                    </div>
                @endif

                <div class="mb-4">
                    <h2 class="login-title mb-2">Bem-vindo de volta</h2>
                    <p class="login-subtitle mb-0">Introduza os seus dados para aceder ao sistema.</p>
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
                    <button type="submit" class="btn btn-primary btn-lg login-submit w-100 mb-3">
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