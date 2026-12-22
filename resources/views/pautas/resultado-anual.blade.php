<x-app-layout>
    @php
        $ordemClasse = (int) ($turmaSelecionada?->classe?->ordem ?? 0);
        $classeExame = in_array($ordemClasse, \App\Services\CalculadoraResultadoAnual::CLASSES_EXAME, true);
    @endphp

    <div class="mb-3">
        <h2 class="fs-4 mb-1">Resultados anuais</h2>
        <p class="text-muted mb-0">
            Consulte os resultados por disciplina e confirme a situação final dos alunos.
        </p>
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

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('pautas.resultado-anual') }}" class="row g-3 align-items-end">
                <div class="col-md-9">
                    <label for="turma_id" class="form-label">Turma e ano letivo</label>
                    <select id="turma_id" name="turma_id" class="form-select" required>
                        <option value="">Seleciona a turma</option>
                        @foreach ($turmas as $turma)
                            <option value="{{ $turma->id }}" @selected(request('turma_id') == $turma->id)>
                                {{ $turma->nome }} — {{ $turma->classe->nome ?? 'Sem classe' }}
                                ({{ $turma->anoLectivo->designacao ?? 'Sem ano letivo' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary w-100" type="submit">Ver resultados</button>
                </div>
            </form>
        </div>
    </div>

    @if ($turmaSelecionada)
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="mb-1">{{ $turmaSelecionada->nome }} · {{ $turmaSelecionada->classe->nome }}</h5>
                <span class="text-muted">
                    Ano letivo {{ $turmaSelecionada->anoLectivo->designacao ?? '—' }} ·
                    {{ $resultadosAlunos->count() }} aluno(s) ativo(s)
                </span>
            </div>

            @if ($pautasFechadas && $precisaConfirmarResultados)
                <form method="POST" action="{{ route('pautas.resultado-anual.confirmar') }}">
                    @csrf
                    <input type="hidden" name="turma_id" value="{{ $turmaSelecionada->id }}">
                    <button type="submit" class="btn btn-success"
                            onclick="return confirm('Confirmar os resultados anuais calculados para esta turma?')">
                        <i class="bi bi-check2-circle"></i> Confirmar resultados anuais
                    </button>
                </form>
            @endif
        </div>

        @if (! $pautasFechadas)
            <div class="alert alert-warning">
                Feche as pautas dos três trimestres de todas as disciplinas antes de confirmar os resultados anuais.
            </div>
        @elseif (! $precisaConfirmarResultados)
            <div class="alert alert-success">
                Os resultados anuais desta turma estão confirmados.
            </div>
        @endif

        @forelse ($resultadosAlunos as $aluno)
            @php
                $resultado = $aluno['resultado'];
                $resultadoLabel = match ($resultado['resultado']) {
                    'transita' => 'Transita',
                    'repete' => 'Repete',
                    'conclui' => 'Conclui',
                    default => 'Pendente',
                };
                $resultadoClasse = match ($resultado['resultado']) {
                    'transita', 'conclui' => 'text-bg-success',
                    'repete' => 'text-bg-danger',
                    default => 'text-bg-warning',
                };
            @endphp

            <div class="card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>{{ $aluno['matricula']->aluno->nome_completo }}</strong>
                        <span class="small text-muted ms-1">{{ $aluno['matricula']->aluno->numero_matricula }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if ($resultado['confirmado'])
                            <span class="badge {{ $resultadoClasse }}">{{ $resultadoLabel }}</span>
                            <span class="small text-muted">Resultado confirmado</span>
                        @else
                            <span class="badge {{ $resultadoClasse }}">Proposta: {{ $resultadoLabel }}</span>
                        @endif
                    </div>
                </div>

                <div class="card-body">
                    <p class="small text-muted mb-2">
                        {{ $resultado['motivo'] ?? 'Aguarda cálculo do resultado anual.' }}
                    </p>

                    @if ($aluno['recursos']->isNotEmpty())
                        <form method="POST" action="{{ route('pautas.recurso') }}" class="row g-2 align-items-end mb-3">
                            @csrf
                            <input type="hidden" name="matricula_id" value="{{ $aluno['matricula']->id }}">
                            @foreach ($aluno['recursos'] as $recurso)
                                <div class="col-auto">
                                    <label class="form-label small mb-1" for="recurso-{{ $aluno['matricula']->id }}-{{ $recurso['id'] }}">
                                        Recurso: {{ $recurso['nome'] }}
                                    </label>
                                    <input type="number" step="0.01" class="form-control form-control-sm"
                                           id="recurso-{{ $aluno['matricula']->id }}-{{ $recurso['id'] }}"
                                           name="recurso[{{ $recurso['id'] }}]" value="{{ $recurso['nota'] }}"
                                           min="{{ $criterios['minimo'] }}" max="{{ $criterios['maximo'] }}">
                                </div>
                            @endforeach
                            <div class="col-auto">
                                <button type="submit" class="btn btn-sm btn-outline-primary">Guardar recurso</button>
                            </div>
                        </form>
                    @endif

                    <details>
                        <summary class="text-primary" style="cursor: pointer">Ver avaliações por disciplina</summary>
                        <div class="table-responsive mt-2">
                            <table class="table table-sm table-bordered align-middle mb-2">
                                <thead class="table-light">
                                    <tr>
                                        <th>Disciplina</th>
                                        <th>1.º Trimestre</th>
                                        <th>2.º Trimestre</th>
                                        <th>3.º Trimestre</th>
                                        @if ($classeExame)
                                            <th>Exame</th>
                                        @endif
                                        <th>{{ $classeExame ? 'MFD / MFED' : 'MFD' }}</th>
                                        <th>Situação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($aluno['detalhes'] as $detalhe)
                                        <tr>
                                            <td>{{ $detalhe['disciplina'] }}</td>
                                            @foreach ($detalhe['valores_trimestrais'] as $valor)
                                                <td>{{ $valor ?? '—' }}</td>
                                            @endforeach
                                            @if ($classeExame)
                                                <td>{{ $detalhe['tem_exame'] ? ($detalhe['exame'] ?? '—') : 'Sem exame' }}</td>
                                            @endif
                                            <td>{{ $detalhe['mfd'] ?? '—' }}</td>
                                            <td>{{ $detalhe['situacao'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>

                </div>
            </div>
        @empty
            <div class="alert alert-info">Não existem matrículas ativas nesta turma.</div>
        @endforelse
    @endif
</x-app-layout>
