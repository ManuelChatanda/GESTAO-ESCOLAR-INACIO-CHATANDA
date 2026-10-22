<x-guest-layout>
    <style>
        .renovar-panel {
            width: 100%;
            max-width: 440px;
        }

        .renovar-title {
            color: #172554;
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: -.04em;
        }

        .renovar-subtitle {
            color: #64748b;
            font-size: .9rem;
        }

        .renovar-panel .form-control {
            border-color: #dbe2ea;
            border-radius: 10px;
            min-height: 52px;
        }

        .renovar-panel .form-control:focus {
            border-color: #60a5fa;
            box-shadow: 0 0 0 .22rem rgba(37, 99, 235, .14);
        }

        .renovar-submit {
            min-height: 52px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            box-shadow: 0 8px 18px rgba(15, 23, 42, .22);
            font-weight: 600;
            transition: transform .15s ease, box-shadow .15s ease;
        }

        .renovar-submit:hover {
            background: linear-gradient(135deg, #1e293b, #334155);
            box-shadow: 0 10px 22px rgba(15, 23, 42, .28);
            transform: translateY(-1px);
        }

        .renovar-submit:focus-visible {
            outline: 3px solid rgba(37, 99, 235, .3);
            outline-offset: 3px;
        }

        .renovar-icon {
            width: 64px;
            height: 64px;
            border-radius: 18px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.8rem;
            margin: 0 auto 1rem;
            box-shadow: 0 10px 22px rgba(37, 99, 235, .25);
        }

        .renovar-panel .form-label {
            color: #0f172a;
            font-size: .85rem;
            font-weight: 700;
        }

        .renovar-panel .input-group-text {
            background: #f8fafc;
            border-color: #dbe2ea;
            border-radius: 10px 0 0 10px;
            color: #64748b;
        }

        .renovar-panel .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }

        .btn-atalho {
            border-radius: 10px;
            font-size: .8rem;
            font-weight: 600;
            border-color: #dbe2ea;
            color: #475569;
        }

        .btn-atalho:hover {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }
    </style>

    <div class="renovar-panel mx-auto">

        {{-- Ícone de topo --}}
        <div class="text-center mb-4">
            <div class="renovar-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h2 class="renovar-title mb-2">Renovação de Licença</h2>
            <p class="renovar-subtitle mb-0">
                Área restrita ao <strong>Administrador do Sistema</strong>
            </p>
        </div>

        {{-- Erros --}}
        @if ($errors->any())
            <div class="alert alert-danger border-2 border-danger mb-4">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Sucesso --}}
        @if (session('sucesso'))
            <div class="alert alert-success mb-4">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('sucesso') }}
            </div>
        @endif

        <form method="POST" action="{{ route('renovar.store') }}">
            @csrf

            {{-- Email --}}
            <div class="mb-3">
                <label for="email" class="form-label">
                    <i class="bi bi-envelope-fill me-1 text-primary"></i> Email Secreto
                </label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email"
                           name="email"
                           id="email"
                           class="form-control"
                           required
                           placeholder="O teu email de dono"
                           autocomplete="email">
                </div>
            </div>

            {{-- Código --}}
            <div class="mb-3">
                <label for="codigo" class="form-label">
                    <i class="bi bi-key-fill me-1 text-primary"></i> Código Secreto
                </label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                    <input type="text"
                           name="codigo"
                           id="codigo"
                           class="form-control"
                           required
                           placeholder="XXXX-XXXX-XXXX"
                           autocomplete="off">
                </div>
            </div>

            <hr class="my-4">

            {{-- Data --}}
            <div class="mb-2">
                <label for="nova_data" class="form-label">
                    <i class="bi bi-calendar-check-fill me-1 text-primary"></i> Renovar até à data:
                </label>
                <input type="date"
                       name="nova_data"
                       id="nova_data"
                       class="form-control"
                       required
                       min="{{ date('Y-m-d', strtotime('+1 day')) }}">
                <small class="text-muted">
                    Escolhe a data limite (ex: 1 semana, 1 mês, 1 ano).
                </small>
            </div>

            {{-- Atalhos Rápidos --}}
            <div class="d-flex gap-2 mt-2 mb-4 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary btn-atalho" onclick="setData(7)">+ 1 Semana</button>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-atalho" onclick="setData(30)">+ 1 Mês</button>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-atalho" onclick="setData(90)">+ 3 Meses</button>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-atalho" onclick="setData(365)">+ 1 Ano</button>
            </div>

            {{-- Botão --}}
            <button type="submit" class="btn btn-dark renovar-submit w-100">
                <i class="bi bi-shield-check me-1"></i> Renovar Sistema
            </button>
        </form>

        {{-- Rodapé --}}
        <div class="text-center text-muted small mt-4">
            <i class="bi bi-lock-fill me-1"></i>
            TANDASOFT &copy; {{ date('Y') }}
        </div>
    </div>

    <script>
        function setData(dias) {
            const data = new Date();
            data.setDate(data.getDate() + dias);
            const dataFormatada = data.toISOString().split('T')[0];
            document.querySelector('input[name="nova_data"]').value = dataFormatada;
        }
    </script>
</x-guest-layout>