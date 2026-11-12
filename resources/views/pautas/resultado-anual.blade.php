<x-app-layout>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <p class="text-body-secondary small mb-1">Pauta Final · Resultado automático</p>
            <h2 class="fs-4 mb-1">Resultado anual dos alunos</h2>
            <p class="text-body-secondary mb-0">Veja quantas disciplinas atingiram o mínimo, confira as avaliações e entenda a proposta de cada aluno.</p>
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
        @php
            $totais = $resultadosAlunos->countBy(fn ($aluno) => $aluno['resultado']['resultado']);
            $ordemDetalhe = (int) ($turmaSelecionada->classe->ordem ?? 0);
            $exameDetalhe = in_array($ordemDetalhe, [6, 9, 12], true);
        @endphp

        <div class="alert alert-info">
            O sistema calcula propostas para a turma toda. A pauta só fica confirmada depois de a Direcção fechar os três
            trimestres de todas as disciplinas e confirmar em lote os casos calculáveis. Os casos pendentes continuam por
            resolver e não podem ser renovados.
        </div>

        <div class="alert alert-light border">
            <strong>Como ler esta tabela:</strong>
            “Disciplinas que atingiram o mínimo” e “Disciplinas abaixo do mínimo” são <strong>contagens de disciplinas</strong>,
            não são as notas do aluno. Abra “Ver avaliações” para consultar os valores/classificações dos três trimestres
            em cada disciplina. @if ($exameDetalhe)<em>Esta é uma classe de exame — as colunas MACT3, Exame Nacional e MFED
            mostram a fórmula ponderada (6ª/9ª: 60% MT3 + 40% Exame; 12ª: 50% MT3 + 50% Exame).</em>@endif
        </div>

        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge text-bg-success">Alunos com resultado “Transita”: {{ $totais->get('transita', 0) }}</span>
            <span class="badge text-bg-danger">Alunos com resultado “Repete”: {{ $totais->get('repete', 0) }}</span>
            <span class="badge text-bg-primary">Alunos com resultado “Conclui”: {{ $totais->get('conclui', 0) }}</span>
            <span class="badge text-bg-warning">Alunos com resultado pendente: {{ $totais->get('pendente', 0) }}</span>
        </div>

        @if ($pautasFechadas)
            <form method="POST" action="{{ route('pautas.resultado-anual.confirmar') }}" class="mb-3"
                  onsubmit="return confirm('Confirmar em lote todos os resultados calculáveis desta turma? Os casos pendentes continuarão sem confirmação.');">
                @csrf
                <input type="hidden" name="turma_id" value="{{ $turmaSelecionada->id }}">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check2-all me-1" aria-hidden="true"></i>
                    Confirmar resultados calculáveis em lote
                </button>
            </form>
        @else
            <div class="alert alert-warning">
                Para confirmar a pauta anual, a Direcção deve primeiro fechar os três períodos de todas as disciplinas
                desta turma na área de lançamento de notas.
            </div>
        @endif

        <div class="card">
            <div class="card-header">
                <strong>{{ $turmaSelecionada->nome }} · {{ $turmaSelecionada->classe->nome }}</strong>
                <span class="text-body-secondary small">
                    {{ $turmaSelecionada->anoLectivo->designacao }} · {{ $resultadosAlunos->count() }} aluno(s)
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Aluno</th>
                            <th>Disciplinas que atingiram o mínimo</th>
                            <th>Disciplinas abaixo do mínimo</th>
                            <th>Resultado</th>
                            <th>Classe para o próximo ano</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($resultadosAlunos as $aluno)
                            @php
                                $resultado = $aluno['resultado'];
                                $rotulos = [
                                    'pendente' => 'Pendente de revisão',
                                    'transita' => 'TRANSITA',
                                    'repete'   => 'N/TRANSITA',
                                    'conclui'  => 'Concluído',
                                ];
                                $cores = [
                                    'pendente' => 'text-bg-warning',
                                    'transita' => 'text-bg-success',
                                    'repete'   => 'text-bg-danger',
                                    'conclui'  => 'text-bg-primary',
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $aluno['matricula']->aluno->nome_completo }}</strong>
                                    <div class="small text-body-secondary">{{ $aluno['matricula']->aluno->numero_matricula }}</div>
                                </td>
                                <td>{{ $aluno['aprovadas'] }} disciplina(s)</td>
                                <td>{{ $aluno['abaixo_do_criterio'] }} disciplina(s)</td>
                                <td>
                                    @if ($resultado['confirmado'] ?? false)
                                        <span class="badge text-bg-success">Confirmado pela Direcção</span>
                                    @elseif ($resultado['resultado'] === 'pendente')
                                        <span class="badge text-bg-warning">Faltam dados/revisão</span>
                                    @else
                                        <span class="badge text-bg-secondary">Calculado</span>
                                    @endif
                                    <span class="badge {{ $cores[$resultado['resultado']] }}">{{ $rotulos[$resultado['resultado']] }}</span>
                                    @if (filled($resultado['motivo'] ?? null))
                                        <div class="small text-body-secondary mt-1">{{ $resultado['motivo'] }}</div>
                                    @endif
                                </td>
                                <td>{{ $resultado['classe_destino'] ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="pt-0">
                                    <details>
                                        <summary class="text-primary" style="cursor: pointer">Ver avaliações por disciplina</summary>
                                        <div class="table-responsive mt-2">
                                            <table class="table table-sm table-bordered mb-2">
                                                <thead>
                                                    <tr>
                                                        <th>Disciplina</th>
                                                        <th>1.º Trimestre</th>
                                                        <th>2.º Trimestre</th>
                                                        @if ($exameDetalhe)
                                                            <th>MACT3</th>
                                                            <th>Exame Nacional</th>
                                                            <th>MFED</th>
                                                        @else
                                                            <th>3.º Trimestre</th>
                                                            <th>MFD</th>
                                                        @endif
                                                        <th>Resumo</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($aluno['detalhes'] as $detalhe)
                                                        <tr>
                                                            <td>{{ $detalhe['disciplina'] }}</td>
                                                            <td>{{ $detalhe['valores_trimestrais'][0] ?? 'Sem avaliação' }}</td>
                                                            <td>{{ $detalhe['valores_trimestrais'][1] ?? 'Sem avaliação' }}</td>
                                                            @if ($exameDetalhe)
                                                                <td>{{ $detalhe['mact3'] ?? '—' }}</td>
                                                                <td class="{{ isset($detalhe['exame']) && $detalhe['exame'] !== null && (float) $detalhe['exame'] < 10 ? 'text-danger fw-bold' : '' }}">
                                                                    {{ $detalhe['exame'] ?? 'Sem exame' }}
                                                                </td>
                                                                <td class="{{ isset($detalhe['mfd']) && $detalhe['mfd'] !== null && (float) $detalhe['mfd'] < 10 ? 'text-danger fw-bold' : 'text-success fw-bold' }}">
                                                                    {{ $detalhe['mfd'] ?? '—' }}
                                                                </td>
                                                            @else
                                                                <td>{{ $detalhe['valores_trimestrais'][2] ?? 'Sem avaliação' }}</td>
                                                                <td class="{{ isset($detalhe['mfd']) && $detalhe['mfd'] !== null && (float) $detalhe['mfd'] < 10 ? 'text-danger fw-bold' : 'text-success fw-bold' }}">
                                                                    {{ $detalhe['mfd'] ?? '—' }}
                                                                </td>
                                                            @endif
                                                            <td>
                                                                {{ $detalhe['situacao'] ?? '' }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-body-secondary">Não há matrículas ativas nesta turma.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-app-layout>