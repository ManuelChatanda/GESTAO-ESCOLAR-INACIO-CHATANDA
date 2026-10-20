<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">{{ $renovacao ? 'Renovar Matrícula' : 'Matrícula Inicial' }}</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ url()->previous() }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success" role="status">{{ session('sucesso') }}</div>
    @endif

    @if ($renovacao)
        <div class="alert alert-info" role="status">
            Renovação de <strong>{{ $aluno->nome_completo }}</strong>. Os dados pessoais existentes serão mantidos; escolha a turma do próximo ano letivo.
        </div>
        @if ($renovacaoConcluida)
            <div class="alert alert-warning" role="status">
                A direção registou a conclusão do ciclo deste aluno. Não é possível renovar a matrícula.
            </div>
        @elseif (in_array($decisaoAnual?->resultado, ['transita', 'repete'], true))
            <div class="alert alert-success" role="status">
                A decisão anual indica <strong>{{ ucfirst($decisaoAnual->resultado) }}</strong>.
                A renovação está limitada à classe <strong>{{ $classeRecomendada?->nome ?? 'não definida' }}</strong>.
            </div>
        @else
            <div class="alert alert-warning" role="status">
                Ainda não há decisão anual final. A turma poderá ser escolhida manualmente; confirme a classe com a direção.
            </div>
        @endif
    @elseif ($alunoFixado)
        <div class="alert alert-info" role="status">
            Cadastro de <strong>{{ $aluno->nome_completo }}</strong> concluído. Selecione a turma para efetivar a matrícula inicial.
        </div>
    @endif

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
            <form method="POST" action="{{ $renovacao ? route('matriculas.renovar.store', $aluno) : route('matriculas.store') }}">
                @csrf

                <div class="row g-3">

                    @if ($alunoFixado)
                        <input type="hidden" name="aluno_id" value="{{ $alunoId }}">
                        <div class="col-md-6">
                            <label class="form-label">Aluno</label>
                            <input type="text" class="form-control" value="{{ $aluno->numero_matricula }} — {{ $aluno->nome_completo }}" readonly>
                        </div>
                    @else
                        <div class="col-md-6">
                            <label class="form-label">Aluno <span class="text-danger">*</span></label>
                            <select name="aluno_id" class="form-select" required>
                                <option value="">-- Selecione --</option>
                                @foreach ($alunos as $a)
                                    <option value="{{ $a->id }}" @selected(old('aluno_id', $alunoId) == $a->id)>
                                        {{ $a->numero_matricula }} — {{ $a->nome_completo }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-md-6">
                        <label class="form-label">Turma <span class="text-danger">*</span></label>
                        <select name="turma_id" class="form-select" required>
                            <option value="">-- Selecione --</option>
                            @foreach ($turmas as $t)
                                @php($ocupacao = $t->matriculas_ativas_count)
                                @php($cheia = $ocupacao >= $t->capacidade_maxima)
                                <option value="{{ $t->id }}"
                                    @selected(old('turma_id', $turmaId) == $t->id)
                                    @disabled($cheia)>
                                    {{ $t->nome }} — {{ $t->classe->nome ?? '' }} — {{ $t->anoLectivo->designacao ?? '' }}
                                    ({{ $ocupacao }}/{{ $t->capacidade_maxima }})
                                    @if($cheia) [CHEIA] @endif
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

                    {{-- 1ª Mensalidade adiantada --}}
                    <div class="col-12">
                        <div class="p-3 rounded" style="background-color: #fff8e1; border-left: 4px solid #ffc107;">
                            <h6 class="mb-3" style="color: #856404;">
                                <i class="bi bi-cash-coin"></i> 1ª Mensalidade (adiantamento)
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Mês <span class="text-danger">*</span></label>
                                    <select name="mes_adiantado" class="form-select" required>
                                        @for ($m = 1; $m <= 12; $m++)
                                            <option value="{{ $m }}" @selected(old('mes_adiantado', now()->month) == $m)>
                                                {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Ano <span class="text-danger">*</span></label>
                                    <input type="number" name="ano_adiantado"
                                           value="{{ old('ano_adiantado', now()->year) }}"
                                           min="2020" max="2100" required
                                           class="form-control">
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                <i class="bi bi-info-circle"></i>
                                A 1ª mensalidade é cobrada no ato da matrícula, além das taxas administrativas.
                            </small>
                        </div>
                    </div>

                </div>

                @if ($turmas->isEmpty())
                    <div class="alert alert-warning mt-3 mb-0">
                        @if ($renovacaoConcluida)
                            Não há renovação disponível para um aluno com ciclo concluído.
                        @elseif ($renovacao && in_array($decisaoAnual?->resultado, ['transita', 'repete'], true))
                            Não há turma com vaga na classe indicada pela decisão anual.
                        @else
                            Não há turmas disponíveis para esta operação. Verifique se o ano letivo e as turmas estão configurados.
                        @endif
                    </div>
                @endif

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary" @disabled($turmas->isEmpty())>
                        <i class="bi bi-check-lg"></i> {{ $renovacao ? 'Confirmar renovação' : 'Concluir matrícula' }}
                    </button>
                    <a href="{{ url()->previous() }}" class="btn btn-secondary">
                        Cancelar
                    </a>
                </div>

            </form>
        </div>
    </div>
</x-app-layout>