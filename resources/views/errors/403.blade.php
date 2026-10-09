<!doctype html>
<html lang="pt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acesso Negado — Gestão Escolar</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
</head>
<body class="bg-body-tertiary">
    <div class="container d-flex align-items-center justify-content-center min-vh-100">
        <div class="text-center">
            <div class="mb-4">
                <i class="bi bi-shield-lock-fill text-danger" style="font-size: 5rem;"></i>
            </div>
            <h1 class="display-4 fw-bold mb-3">Acesso Negado</h1>
            <p class="lead text-muted mb-4">
                Não tens permissão para aceder a esta área.
                <br>
                O teu perfil é: <strong>{{ Auth::user()->perfil ?? 'visitante' }}</strong>
            </p>
            <div class="d-flex gap-2 justify-content-center">
                <a href="{{ route('dashboard') }}" class="btn btn-primary">
                    <i class="bi bi-house-door"></i> Voltar ao Dashboard
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger">
                        <i class="bi bi-box-arrow-right"></i> Sair
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>