<x-app-layout>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <p class="text-body-secondary small mb-1">Pauta Final · Direção</p>
            <h2 class="fs-4 mb-1">Resultado anual dos alunos</h2>
            <p class="text-body-secondary mb-0">Consolidação das disciplinas e registo da decisão final da escola.</p>
        </div>
        <a href="{{ route('pautas.index', $turmaSelecionada ? ['turma_id' => $turmaSelecionada->id] : []) }}"
           class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Voltar à pauta
        </a>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('pautas.resultado-anual') }}" class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label for="turma_id" class="form-label">Turma e ano letivo</label>
                    <select id="turma_id" name="turma_id" class="form-select" required>
                        <option value="">Selecione a turma</option>
                        @foreach ($turmas as $turma)
                            <option value="{{ $turma->id }}" @selected($turmaSelecionada?->id === $turma->id)>
                                {{ $turma->nome }} — {{ $turma->classe->nome ?? 'Sem classe' }}
                                ({{ $turma->anoLectivo->designacao ?? 'Sem ano letivo' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search me-1" aria-hidden="true"></i> Consultar resultados
                    </button>
                </div>
            </form>
        </div>
    </div>

    @if ($turmaSelecionada)
        <div class="alert alert-info">
            A situação por disciplina é calculada com os critérios já configurados. A decisão de transitar, repetir
            ou concluir é registada pela direção/administração e não é aplicada automaticamente pelo sistema.
        </div>

        @if ($disciplinas->isEmpty())
            <div class="alert alert-warning">Não há disciplinas curriculares associadas a esta turma.</div>
        @elseif ($resultadosAlunos->isEmpty())
            <div class="alert alert-warning">Não há matrículas ativas nesta turma e ano letivo.</div>
        @else
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h3 class="fs-6 mb-0">{{ $turmaSelecionada->nome }} · {{ $turmaSelecionada->classe->nome }}</h3>
                    <span class="text-body-secondary small">
                        {{ $turmaSelecionada->anoLectivo->designacao }} · {{ $resultadosAlunos->count() }} aluno(s)
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Aluno</th>
                                <th>Consolidação</th>
                                <th>Decisão final</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($resultadosAlunos as $resultadoAluno)
                                @php
                                    $matricula = $resultadoAluno['matricula'];
                                    $resultadoGuardado = $matricula->resultadoAnual;
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $matricula->aluno->nome_completo }}</strong>
                                        <div class="small text-body-secondary">{{ $matricula->aluno->numero_matricula }}</div>
                                    </td>
                                    <td>
                                        @if ($criterios['qualitativo'])
                                            <span class="badge text-bg-success">{{ $resultadoAluno['completas'] }} completas</span>
                                            @if ($resultadoAluno['pendentes'] > 0)
                                                <span class="badge text-bg-warning">{{ $resultadoAluno['pendentes'] }} pendente(s)</span>
                                            @endif
                                        @else
                                            <span class="badge text-bg-success">{{ $resultadoAluno['aprovadas'] }} dentro do critério</span>
                                            @if ($resultadoAluno['abaixo_do_criterio'] > 0)
                                                <span class="badge text-bg-danger">{{ $resultadoAluno['abaixo_do_criterio'] }} abaixo</span>
                                            @endif
                                            @if ($resultadoAluno['pendentes'] > 0)
                                                <span class="badge text-bg-warning">{{ $resultadoAluno['pendentes'] }} pendente(s)</span>
                                            @endif
                                        @endif
                                        <details class="small mt-2">
                                            <summary class="link-primary">Ver disciplinas</summary>
                                            <ul class="list-unstyled mb-0 mt-2">
                                                @foreach ($resultadoAluno['detalhes'] as $detalhe)
                                                    <li class="d-flex flex-wrap justify-content-between gap-2 border-bottom py-1">
                                                        <span>{{ $detalhe['disciplina'] }}</span>
                                                        <span>
                                                            @if ($detalhe['media_anual'] !== null)
                                                                Média {{ number_format((float) $detalhe['media_anual'], 0, ',', '.') }} ·
                                                            @elseif ($criterios['qualitativo'])
                                                                {{ implode(' / ', $detalhe['classificacoes']) }} ·
                                                            @endif
                                                            {{ ucfirst($detalhe['situacao']) }}
                                                        </span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </details>
                                    </td>
                                    <td class="annual-decision-cell">
                                        <form method="POST" action="{{ route('pautas.resultado-anual.guardar', $matricula) }}"
                                              class="row g-2 align-items-end">
                                            @csrf
                                            @method('PATCH')
                                            <div class="col-12 col-lg-4">
                                                <label class="form-label small" for="resultado-{{ $matricula->id }}">Resultado</label>
                                                <select id="resultado-{{ $matricula->id }}" name="resultado" class="form-select form-select-sm" required>
                                                    @foreach ([
                                                        'pendente' => 'Pendente',
                                                        'transita' => 'Transita',
                                                        'repete' => 'Repete',
                                                        'conclui' => 'Conclui',
                                                    ] as $valor => $rotulo)
                                                        <option value="{{ $valor }}" @selected(($resultadoGuardado?->resultado ?? 'pendente') === $valor)>
                                                            {{ $rotulo }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12 col-lg-4">
                                                <label class="form-label small" for="classe-{{ $matricula->id }}">Classe seguinte</label>
                                                <select id="classe-{{ $matricula->id }}" name="classe_seguinte_id" class="form-select form-select-sm">
                                                    <option value="">Não se aplica</option>
                                                    @foreach ($classes as $classe)
                                                        <option value="{{ $classe->id }}" @selected($resultadoGuardado?->classe_seguinte_id === $classe->id)>
                                                            {{ $classe->nome }} · {{ $classe->nivelEnsino->nome ?? 'Nível' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-12 col-lg-4">
                                                <label class="form-label small" for="observacao-{{ $matricula->id }}">Observação</label>
                                                <input id="observacao-{{ $matricula->id }}" type="text" name="observacao"
                                                       class="form-control form-control-sm" maxlength="500"
                                                       value="{{ $resultadoGuardado?->observacao }}" placeholder="Opcional">
                                            </div>
                                            <div class="col-12 d-flex justify-content-between align-items-center gap-2">
                                                @if ($resultadoGuardado?->decidido_em)
                                                    <span class="small text-body-secondary">
                                                        Registado em {{ $resultadoGuardado->decidido_em->format('d/m/Y H:i') }}
                                                    </span>
                                                @else
                                                    <span class="small text-body-secondary">Ainda sem decisão</span>
                                                @endif
                                                <button type="submit" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-check2 me-1" aria-hidden="true"></i> Guardar decisão
                                                </button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif
</x-app-layout>