<x-app-layout>
    <div class="matricula-heading">
        <div>
            <p class="matricula-eyebrow"><i class="bi bi-journal-check"></i> Gestão de alunos</p>
            <h1>{{ $renovacao ? 'Renovar matrícula' : 'Nova matrícula' }}</h1>
            <p class="text-muted mb-0">
                {{ $renovacao ? 'Confirme a turma e o período de pagamento do próximo ano lectivo.' : 'Preencha os dados e reveja o resumo antes de concluir.' }}
            </p>
        </div>
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Voltar
        </a>
    </div>

    <div class="matricula-steps mb-4" aria-label="Etapas da matrícula">
        <div class="matricula-step is-current">
            <span>1</span><strong>Dados da matrícula</strong>
        </div>
        <span class="matricula-step-line" aria-hidden="true"></span>
        <div class="matricula-step">
            <span>2</span><strong>Rever e concluir</strong>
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
                A pauta anual confirmada indica conclusão do ciclo. Não é possível renovar a matrícula.
            </div>
        @elseif (in_array($decisaoAnual['resultado'] ?? null, ['transita', 'repete'], true))
            <div class="alert alert-success" role="status">
                Resultado confirmado pela Direcção: <strong>{{ ucfirst($decisaoAnual['resultado']) }}</strong>.
                A renovação está limitada à classe <strong>{{ $classeRecomendada?->nome ?? 'não definida' }}</strong>.
            </div>
        @else
            <div class="alert alert-warning" role="status">
                A renovação aguarda a confirmação da pauta anual: {{ $decisaoAnual['motivo'] ?? 'resultado pendente' }}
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

    <form method="POST" action="{{ $renovacao ? route('matriculas.renovar.store', $aluno) : route('matriculas.store') }}">
        @csrf

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <div class="card matricula-form-card">
                    <div class="card-body">
                        <section class="matricula-form-section" aria-labelledby="matricula-student-heading">
                            <header class="matricula-section-heading">
                                <span class="matricula-section-number">1</span>
                                <div>
                                    <h2 id="matricula-student-heading">Aluno e turma</h2>
                                    <p>Seleccione o aluno e uma turma com vaga disponível.</p>
                                </div>
                            </header>

                            <div class="row g-3">
                                @if ($alunoFixado)
                                    <input type="hidden" name="aluno_id" id="aluno_id" value="{{ $alunoId }}">
                                    <div class="col-md-6">
                                        <label for="aluno_fixo" class="form-label">Aluno</label>
                                        <input id="aluno_fixo" type="text" class="form-control" value="{{ $aluno->numero_matricula }} — {{ $aluno->nome_completo }}" readonly>
                                    </div>
                                @else
                                    <div class="col-md-6">
                                        <label for="aluno_id" class="form-label">Aluno <span class="text-danger">*</span></label>
                                        <select name="aluno_id" id="aluno_id" class="form-select" required>
                                            <option value="">Seleccione um aluno</option>
                                            @foreach ($alunos as $a)
                                                <option value="{{ $a->id }}" @selected(old('aluno_id', $alunoId) == $a->id)>
                                                    {{ $a->numero_matricula }} — {{ $a->nome_completo }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="col-md-6">
                                    <label for="turma_id" class="form-label">Turma <span class="text-danger">*</span></label>
                                    <select name="turma_id" id="turma_id" class="form-select" required>
                                        <option value="">Seleccione uma turma</option>
                                        @foreach ($turmas as $t)
                                            @php($ocupacao = $t->matriculas_ativas_count)
                                            @php($cheia = $ocupacao >= $t->capacidade_maxima)
                                            <option value="{{ $t->id }}"
                                                data-turma="{{ $t->nome }}"
                                                data-classe="{{ $t->classe->nome ?? '' }}"
                                                data-ano="{{ $t->anoLectivo->designacao ?? '' }}"
                                                data-ocupacao="{{ $ocupacao }}"
                                                data-capacidade="{{ $t->capacidade_maxima }}"
                                                @selected(old('turma_id', $turmaId) == $t->id)
                                                @disabled($cheia)>
                                                {{ $t->nome }} — {{ $t->classe->nome ?? '' }} — {{ $t->anoLectivo->designacao ?? '' }}
                                                ({{ $ocupacao }}/{{ $t->capacidade_maxima }})
                                                @if($cheia) [Lotada] @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Turmas lotadas não podem ser seleccionadas.</div>
                                </div>

                                <div class="col-md-6">
                                    <label for="data_matricula" class="form-label">Data da matrícula <span class="text-danger">*</span></label>
                                    <input type="date" name="data_matricula" id="data_matricula"
                                           value="{{ old('data_matricula', date('Y-m-d')) }}"
                                           class="form-control" required>
                                </div>
                            </div>
                        </section>

                        <section class="matricula-form-section" aria-labelledby="matricula-payment-heading">
                            <header class="matricula-section-heading">
                                <span class="matricula-section-number">2</span>
                                <div>
                                    <h2 id="matricula-payment-heading">Primeira propina</h2>
                                    <p>Indique o mês e o ano da propina adiantada no acto da matrícula.</p>
                                </div>
                            </header>

                            <div class="matricula-payment-box">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="mes_adiantado" class="form-label">Mês <span class="text-danger">*</span></label>
                                        <select name="mes_adiantado" id="mes_adiantado" class="form-select" required>
                                            @for ($m = 1; $m <= 12; $m++)
                                                <option value="{{ $m }}" @selected(old('mes_adiantado', now()->month) == $m)>
                                                    {{ \Carbon\Carbon::create()->month($m)->translatedFormat('F') }}
                                                </option>
                                            @endfor
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="ano_adiantado" class="form-label">Ano <span class="text-danger">*</span></label>
                                        <input type="number" name="ano_adiantado" id="ano_adiantado"
                                               value="{{ old('ano_adiantado', now()->year) }}"
                                               min="2020" max="2100" required class="form-control">
                                    </div>
                                </div>
                                <p class="form-text mb-0 mt-3">
                                    <i class="bi bi-info-circle me-1"></i>
                                    A propina e as taxas configuradas serão emitidas após a matrícula.
                                </p>
                            </div>
                        </section>

                        @if ($turmas->isEmpty())
                            <div class="alert alert-warning mt-3 mb-0">
                                @if ($renovacaoConcluida)
                                    Não há renovação disponível para um aluno com ciclo concluído.
                                @elseif ($renovacao && in_array($decisaoAnual['resultado'] ?? null, ['transita', 'repete'], true))
                                    Não há turma com vaga na classe indicada pelo resultado automático.
                                @elseif ($renovacao && ($decisaoAnual['resultado'] ?? null) === 'pendente')
                                    A renovação só fica disponível depois de a Direcção confirmar o resultado anual.
                                @else
                                    Não há turmas disponíveis para esta operação. Verifique se o ano letivo e as turmas estão configurados.
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <aside class="col-lg-4">
                <div class="matricula-summary-card">
                    <span class="matricula-summary-label"><i class="bi bi-clipboard2-check"></i> Revisão</span>
                    <h2>Resumo da matrícula</h2>
                    <p class="text-muted">Confirme os dados antes de continuar.</p>

                    <dl class="matricula-summary-list">
                        <div>
                            <dt>Aluno</dt>
                            <dd id="resumo-aluno">{{ $alunoFixado ? $aluno->nome_completo : 'Ainda não seleccionado' }}</dd>
                        </div>
                        <div>
                            <dt>Turma / classe</dt>
                            <dd id="resumo-turma">Ainda não seleccionada</dd>
                        </div>
                        <div>
                            <dt>Ocupação da turma</dt>
                            <dd id="resumo-ocupacao">—</dd>
                        </div>
                        <div>
                            <dt>Ano lectivo</dt>
                            <dd id="resumo-ano">—</dd>
                        </div>
                        <div>
                            <dt>Data da matrícula</dt>
                            <dd id="resumo-data">—</dd>
                        </div>
                        <div>
                            <dt>Propina adiantada</dt>
                            <dd id="resumo-propina">—</dd>
                        </div>
                    </dl>

                    <div class="matricula-summary-note">
                        <i class="bi bi-receipt"></i>
                        <span>As taxas dependem do tipo de aluno e dos valores definidos para a classe. Apenas valores configurados são emitidos.</span>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mt-3" @disabled($turmas->isEmpty())>
                        <i class="bi bi-check2-circle"></i> {{ $renovacao ? 'Confirmar renovação' : 'Concluir matrícula' }}
                    </button>
                    <a href="{{ url()->previous() }}" class="btn btn-outline-secondary w-100 mt-2">Cancelar</a>
                </div>
            </aside>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const aluno = document.getElementById('aluno_id');
            const turma = document.getElementById('turma_id');
            const data = document.getElementById('data_matricula');
            const mes = document.getElementById('mes_adiantado');
            const ano = document.getElementById('ano_adiantado');

            const setText = (id, value) => {
                document.getElementById(id).textContent = value || '—';
            };

            const actualizarResumo = () => {
                const alunoSelecionado = aluno?.tagName === 'SELECT'
                    ? aluno.options[aluno.selectedIndex]
                    : null;
                const turmaSelecionada = turma.options[turma.selectedIndex];

                setText('resumo-aluno', alunoSelecionado?.value ? alunoSelecionado.textContent.trim() : (aluno?.tagName === 'INPUT' ? document.getElementById('aluno_fixo').value : 'Ainda não seleccionado'));
                setText('resumo-turma', turmaSelecionada?.value ? `${turmaSelecionada.dataset.turma} — ${turmaSelecionada.dataset.classe}` : 'Ainda não seleccionada');
                setText('resumo-ocupacao', turmaSelecionada?.value
                    ? `${turmaSelecionada.dataset.ocupacao}/${turmaSelecionada.dataset.capacidade} alunos`
                    : '—');
                setText('resumo-ano', turmaSelecionada?.value ? turmaSelecionada.dataset.ano : '—');
                setText('resumo-data', data.value ? new Date(`${data.value}T00:00:00`).toLocaleDateString('pt-PT') : '—');
                setText('resumo-propina', `${mes.options[mes.selectedIndex].text} de ${ano.value || '—'}`);
            };

            [aluno, turma, data, mes, ano].filter(Boolean).forEach((campo) => {
                campo.addEventListener('change', actualizarResumo);
                campo.addEventListener('input', actualizarResumo);
            });
            actualizarResumo();
        });
    </script>
</x-app-layout>