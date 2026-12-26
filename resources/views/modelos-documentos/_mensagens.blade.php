@if (session('sucesso'))
    <div class="alert alert-success" role="status"><i class="bi bi-check-circle me-1"></i>{{ session('sucesso') }}</div>
@endif
@if (session('avisos'))
    <div class="alert alert-warning" role="status">
        <strong>Confirme no modelo importado:</strong>
        <ul class="mb-0 mt-1">@foreach (session('avisos') as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0">@foreach ($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
    </div>
@endif
