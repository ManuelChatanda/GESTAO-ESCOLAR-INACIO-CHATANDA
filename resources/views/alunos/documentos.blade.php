<x-app-layout>
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h2 class="fs-4 mb-1">Documentos do aluno</h2>
            <p class="text-muted mb-0">{{ $aluno->nome_completo }} — matrícula {{ $aluno->numero_matricula }}</p>
        </div>
        <a href="{{ route('alunos.show', $aluno) }}" class="btn btn-outline-secondary">Voltar à ficha</a>
    </div>
    @if (session('sucesso'))<div class="alert alert-success">{{ session('sucesso') }}</div>@endif
    @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach</div>@endif

    <div class="card mb-4">
        <div class="card-header"><strong>Adicionar documento</strong></div>
        <div class="card-body">
            <form method="POST" action="{{ route('alunos.documentos.store', $aluno) }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label for="tipo" class="form-label">Tipo de documento</label>
                    <select class="form-select" id="tipo" name="tipo" required>
                        <option value="">Seleccionar</option>
                        @foreach ($tipos as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="titulo" class="form-label">Nome/título</label>
                    <input class="form-control" id="titulo" name="titulo" value="{{ old('titulo') }}" maxlength="150" required>
                </div>
                <div class="col-md-4">
                    <label for="ficheiro" class="form-label">Ficheiro</label>
                    <input class="form-control" id="ficheiro" name="ficheiro" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                    <div class="form-text">PDF, imagem ou documento Word, até 10 MB. O ficheiro fica privado.</div>
                </div>
                <div class="col-12">
                    <label for="observacao" class="form-label">Observação (opcional)</label>
                    <input class="form-control" id="observacao" name="observacao" value="{{ old('observacao') }}" maxlength="500">
                </div>
                <div class="col-12"><button class="btn btn-primary">Guardar documento</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><strong>Arquivo do aluno ({{ $documentos->count() }})</strong></div>
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead><tr><th>Documento</th><th>Tipo</th><th>Ficheiro</th><th>Enviado por</th><th>Data</th><th class="text-end">Acções</th></tr></thead>
                <tbody>
                    @forelse ($documentos as $documento)
                        <tr>
                            <td>{{ $documento->titulo }}@if($documento->observacao)<div class="small text-muted">{{ $documento->observacao }}</div>@endif</td>
                            <td>{{ $tipos[$documento->tipo] ?? $documento->tipo }}</td>
                            <td>{{ $documento->nome_original }}<div class="small text-muted">{{ number_format($documento->tamanho / 1024, 0) }} KB</div></td>
                            <td>{{ $documento->enviadoPor->name ?? '—' }}</td>
                            <td>{{ $documento->created_at->format('d/m/Y H:i') }}</td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('alunos.documentos.download', [$aluno, $documento]) }}">Descarregar</a>
                                <form class="d-inline" method="POST" action="{{ route('alunos.documentos.destroy', [$aluno, $documento]) }}" onsubmit="return confirm('Remover este documento?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Ainda não foram anexados documentos a este aluno.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
