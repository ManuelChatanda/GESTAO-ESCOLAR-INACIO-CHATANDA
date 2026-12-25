<x-app-layout>
    <div class="container-fluid py-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h1 class="h3 mb-1">Modelos de documentos</h1>
                <p class="text-muted mb-0">O modelo em uso substitui o desenho de origem do sistema. Os documentos saem sempre em PDF.</p>
            </div>
            <a href="{{ route('modelos-documentos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Novo modelo</a>
        </div>

        @include('modelos-documentos._mensagens')

        @foreach ($tipos as $tipo => $nomeTipo)
            @php($lista = $modelos->get($tipo, collect()))
            <section class="card mb-3" aria-labelledby="tipo-{{ $tipo }}">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 id="tipo-{{ $tipo }}" class="h6 mb-0">{{ $nomeTipo }}</h2>
                    <a href="{{ route('modelos-documentos.create', ['tipo' => $tipo]) }}" class="btn btn-sm btn-outline-primary ms-auto">Adicionar</a>
                </div>
                @if ($lista->isEmpty())
                    <div class="card-body text-muted small">
                        {{ $tipo === 'outro' ? 'Crie aqui documentos que o sistema não tem, como uma autorização ou um termo. São emitidos sem cobrança.' : 'Sem modelos. É usado o desenho de origem do sistema.' }}
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <tbody>
                            @foreach ($lista as $modelo)
                                <tr>
                                    <td>
                                        <a href="{{ route('modelos-documentos.edit', $modelo) }}" class="fw-semibold text-decoration-none">{{ $modelo->nome }}</a>
                                        @if ($modelo->activo)<span class="badge text-bg-success ms-1">Em uso</span>@endif
                                        <div class="small text-muted">
                                            {{ \App\Models\ModeloDocumento::FORMATOS[$modelo->formato] }} ·
                                            {{ str_replace('.', ',', $modelo->largura_mm) }} × {{ str_replace('.', ',', $modelo->altura_mm) }} mm ·
                                            alterado em {{ $modelo->updated_at->timezone('Africa/Luanda')->format('d/m/Y H:i') }}
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                            <form method="POST" action="{{ route('modelos-documentos.estado', $modelo) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="activo" value="{{ $modelo->activo ? 0 : 1 }}">
                                                <button class="btn btn-sm {{ $modelo->activo ? 'btn-outline-secondary' : 'btn-success' }}">{{ $modelo->activo ? 'Deixar de usar' : 'Usar este' }}</button>
                                            </form>
                                            <a href="{{ route('modelos-documentos.previa', $modelo) }}" target="_blank" class="btn btn-sm btn-outline-secondary">Ver PDF</a>
                                            <a href="{{ route('modelos-documentos.edit', $modelo) }}" class="btn btn-sm btn-outline-primary">Editar</a>
                                            <form method="POST" action="{{ route('modelos-documentos.duplicar', $modelo) }}">
                                                @csrf
                                                <button class="btn btn-sm btn-outline-secondary">Duplicar</button>
                                            </form>
                                            <form method="POST" action="{{ route('modelos-documentos.destroy', $modelo) }}"
                                                  data-confirmar="Eliminar o modelo “{{ $modelo->nome }}”? Não é possível recuperá-lo.{{ $modelo->activo && $tipo !== 'outro' ? ' Está em uso: volta a sair o desenho de origem do sistema.' : '' }}">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endforeach
    </div>
    <script>
        document.querySelectorAll('form[data-confirmar]').forEach((f) => f.addEventListener('submit', (e) => {
            if (!confirm(f.dataset.confirmar)) e.preventDefault();
        }));
    </script>
</x-app-layout>
