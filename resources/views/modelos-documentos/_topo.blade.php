<a href="{{ route('modelos-documentos.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Modelos de documentos</a>
<div class="d-flex flex-wrap align-items-end gap-2 mt-1 mb-2">
    <div class="flex-grow-1" style="min-width: 220px">
        <label class="form-label small mb-1" for="mNome">{{ \App\Models\ModeloDocumento::TIPOS[$modelo->tipo] }} @if ($modelo->activo)<span class="badge text-bg-success">Em uso</span>@else<span class="badge text-bg-secondary">Não está em uso</span>@endif</label>
        <input id="mNome" class="form-control" maxlength="120" value="{{ $modelo->nome }}">
    </div>
    <div>
        <label class="form-label small mb-1" for="mAluno">Pré-visualizar com</label>
        <div class="input-group">
            <input id="mAluno" class="form-control" placeholder="Dados de exemplo ou n.º do aluno">
            <button type="button" id="mPrevia" class="btn btn-outline-secondary"><i class="bi bi-file-pdf"></i> Ver PDF</button>
        </div>
    </div>
    <button type="button" id="mGuardar" class="btn btn-primary"><i class="bi bi-save"></i> Guardar</button>
    @unless ($modelo->activo)
        <form method="POST" action="{{ route('modelos-documentos.estado', $modelo) }}" id="mActivar">
            @csrf @method('PATCH')<input type="hidden" name="activo" value="1">
            <button class="btn btn-success">Guardar e usar</button>
        </form>
    @endunless
</div>
<div id="mEstado" class="small mb-2" role="status" aria-live="polite"></div>
<script type="application/json" id="mConfig">@json($configuracao, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)</script>
