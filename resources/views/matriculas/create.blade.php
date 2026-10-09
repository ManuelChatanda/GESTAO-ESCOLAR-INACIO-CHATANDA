<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">Matricular Aluno em Turma</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ url()->previous() }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Corrige os seguintes erros:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('matriculas.store') }}">
                @csrf

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Aluno <span class="text-danger">*</span></label>
                        <select name="aluno_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($alunos as $a)
                                <option value="{{ $a->id }}"
                                    @selected(old('aluno_id', $alunoId) == $a->id)>
                                    {{ $a->numero_matricula }} — {{ $a->nome_completo }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Turma <span class="text-danger">*</span></label>
                        <select name="turma_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($turmas as $t)
                                @php
                                    $ocupacao = $t->matriculas()->where('estado', 'ativa')->count();
                                    $cheia = $ocupacao >= $t->capacidade_maxima;
                                @endphp
                                <option value="{{ $t->id }}"
                                    @selected(old('turma_id', $turmaId) == $t->id)
                                    @disabled($cheia)>
                                    {{ $t->nome }} — {{ $t->classe->nome ?? '' }}
                                    ({{ $ocupacao }}/{{ $t->capacidade_maxima }})
                                    @if($cheia) [CHEIA] @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Ano Lectivo <span class="text-danger">*</span></label>
                        <select name="ano_lectivo_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($anosLectivos as $ano)
                                <option value="{{ $ano->id }}"
                                    @selected(old('ano_lectivo_id', $anoLectivoId) == $ano->id)>
                                    {{ $ano->designacao }}
                                    @if($ano->ativo) (ativo) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Data de Matrícula <span class="text-danger">*</span></label>
                        <input type="date" name="data_matricula"
                               value="{{ old('data_matricula', date('Y-m-d')) }}"
                               class="form-control" required>
                    </div>

                </div>

          

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Matricular
                    </button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>