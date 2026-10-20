<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Transferir Aluno de Turma</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('alunos.show', $matricula->aluno) }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Corrija os seguintes erros:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <p><strong>Aluno:</strong> {{ $matricula->aluno->nome_completo }}</p>
            <p><strong>Ano letivo:</strong> {{ $matricula->anoLectivo->designacao }}</p>
            <p><strong>Turma atual:</strong> {{ $matricula->turma->nome }} — {{ $matricula->turma->classe->nome ?? '' }}</p>

            @if ($turmas->isEmpty())
                <div class="alert alert-warning mb-0">Não há outra turma disponível neste ano letivo.</div>
            @else
                <form method="POST" action="{{ route('matriculas.transferir.store', $matricula) }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="turma_destino_id" class="form-label">Nova turma <span class="text-danger">*</span></label>
                            <select id="turma_destino_id" name="turma_destino_id" class="form-select" required>
                                <option value="">-- Selecione --</option>
                                @foreach ($turmas as $turma)
                                    @php($cheia = $turma->matriculas_ativas_count >= $turma->capacidade_maxima)
                                    <option value="{{ $turma->id }}" @selected(old('turma_destino_id') == $turma->id) @disabled($cheia)>
                                        {{ $turma->nome }} — {{ $turma->classe->nome ?? '' }}
                                        ({{ $turma->matriculas_ativas_count }}/{{ $turma->capacidade_maxima }})
                                        @if ($cheia) [CHEIA] @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="data_transferencia" class="form-label">Data da transferência <span class="text-danger">*</span></label>
                            <input id="data_transferencia" type="date" name="data_transferencia" value="{{ old('data_transferencia', date('Y-m-d')) }}" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label for="motivo" class="form-label">Motivo <small class="text-muted">(opcional)</small></label>
                            <input id="motivo" type="text" name="motivo" value="{{ old('motivo') }}" class="form-control" maxlength="255">
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-left-right"></i> Confirmar transferência
                        </button>
                        <a href="{{ route('alunos.show', $matricula->aluno) }}" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>