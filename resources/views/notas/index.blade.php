<x-app-layout>
    <div class="mb-3">
        <h2 class="fs-4 mb-1">Mini-Pauta</h2>
        <p class="text-muted mb-0">Registo do percurso de avaliação dos alunos por disciplina e trimestre.</p>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    @if (session('errors') && session('errors')->has('exception'))
        <div class="alert alert-danger">{{ session('errors')->first('exception') }}</div>
    @endif

    @if ($criterios)
        <div class="alert alert-info">
            <strong>Critérios para {{ $turmaSelecionada->classe->nome }}:</strong>
            @if ($criterios['qualitativo'])
                registo qualitativo e descritivo (Excelente, Bom, Suficiente ou Insuficiente), sem média numérica.
                A classificação final do trimestre é indicada pelo professor.
            @else
                escala de {{ $criterios['escala'] }} valores. A média trimestral é calculada quando
                MAC, prova do professor e prova trimestral estiverem preenchidas:
                <strong>(MAC + prova do professor + prova trimestral) / 3</strong>, arredondada à unidade.
                Aprovação na disciplina a partir de {{ $criterios['aprovacao'] }} valores.
                A nota de exame é registada separadamente.
            @endif
            <div class="small mt-1">
                A transição de classe depende do conjunto das disciplinas e dos critérios anuais aplicáveis;
                esta pauta apresenta o resultado da disciplina no trimestre.
            </div>
        </div>
    @else
        <div class="alert alert-info">
            O Primário até à 4.ª Classe usa registo qualitativo e descritivo; a 5.ª e 6.ª Classes usam
            escala de 1 a 10; o I e II Ciclos do Secundário usam escala de 0 a 20.
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('notas.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <label for="turma_id" class="form-label">Turma</label>
                        <select id="turma_id" name="turma_id" class="form-select" required>
                            <option value="">Seleciona a turma</option>
                            @foreach ($turmas as $turma)
                                <option value="{{ $turma->id }}" @selected(request('turma_id') == $turma->id)>
                                    {{ $turma->nome }} — {{ $turma->classe->nome ?? 'Sem classe' }}
                                    ({{ $turma->anoLectivo->designacao ?? 'Sem ano lectivo' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="disciplina_id" class="form-label">Disciplina</label>
                        <select id="disciplina_id" name="disciplina_id" class="form-select" required>
                            <option value="">Seleciona a disciplina</option>
                            @foreach ($disciplinas as $disciplina)
                                <option value="{{ $disciplina->id }}" @selected(request('disciplina_id') == $disciplina->id)>
                                    {{ $disciplina->nome }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="periodo" class="form-label">Período</label>
                        <select id="periodo" name="periodo" class="form-select" required>
                            <option value="">Seleciona o trimestre</option>
                            <option value="1_trimestre" @selected(request('periodo') === '1_trimestre')>1.º Trimestre</option>
                            <option value="2_trimestre" @selected(request('periodo') === '2_trimestre')>2.º Trimestre</option>
                            <option value="3_trimestre" @selected(request('periodo') === '3_trimestre')>3.º Trimestre</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="bi bi-search"></i> Abrir pauta
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if (request()->filled('turma_id') && $turmaSelecionada && $disciplinas->isEmpty())
        <div class="alert alert-warning">
            @if (Auth::user()->isProfessor())
                Ainda não tens disciplinas atribuídas nesta turma. Pede à direção para te associar às disciplinas.
            @else
                Não encontrámos disciplinas para a classe/curso desta turma.
                Confirma se a disciplina está cadastrada para
                <strong>{{ $turmaSelecionada->classe->nome }}</strong>
                @if ($turmaSelecionada->curso)
                    e para o curso <strong>{{ $turmaSelecionada->curso->nome }}</strong>
                    (ou como disciplina comum).
                @endif
            @endif
            @if (!Auth::user()->isProfessor())
                <div class="mt-2">
                    <a class="btn btn-sm btn-outline-primary"
                       href="{{ route('turmas.disciplinas', $turmaSelecionada) }}">
                        Ver disciplinas e professores da turma
                    </a>
                </div>
            @endif
        </div>
    @elseif (request()->filled('turma_id') && $turmaSelecionada && !Auth::user()->isProfessor())
        <div class="alert alert-light border">
            As disciplinas apresentadas são as cadastradas para a classe/curso selecionado.
            Para permitir que um professor lance notas, associa-o à disciplina em
            <a href="{{ route('turmas.disciplinas', $turmaSelecionada) }}">disciplinas e professores da turma</a>.
        </div>
    @endif

    @if (request()->filled('turma_id') && request()->filled('disciplina_id') && request()->filled('periodo'))
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    {{ $turmaSelecionada->nome }} · {{ $disciplinas->firstWhere('id', (int) request('disciplina_id'))?->nome }}
                    · {{ str_replace('_', ' ', ucfirst(request('periodo'))) }}
                </h5>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge {{ $pautaBloqueada ? 'text-bg-warning' : 'text-bg-secondary' }}">
                        {{ $pautaBloqueada ? 'Pauta fechada' : $matriculas->count().' aluno(s)' }}
                    </span>
                    @if (in_array(Auth::user()->perfil, ['admin', 'direcao']))
                        <form method="POST" action="{{ route('notas.pauta.fechamento') }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="turma_id" value="{{ $turmaSelecionada->id }}">
                            <input type="hidden" name="disciplina_id" value="{{ request('disciplina_id') }}">
                            <input type="hidden" name="periodo" value="{{ request('periodo') }}">
                            <input type="hidden" name="bloqueado" value="{{ $pautaBloqueada ? 0 : 1 }}">
                            <button type="submit" class="btn btn-sm {{ $pautaBloqueada ? 'btn-outline-success' : 'btn-outline-warning' }}">
                                <i class="bi {{ $pautaBloqueada ? 'bi-unlock' : 'bi-lock' }} me-1"></i>
                                {{ $pautaBloqueada ? 'Reabrir pauta' : 'Fechar pauta' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="card-body">
                @if ($pautaBloqueada)
                    <div class="alert alert-warning">
                        Esta pauta está fechada. Somente a direção ou administração pode reabri-la.
                    </div>
                @endif
                @if ($matriculas->isNotEmpty())
                    @php($classeCorNota = fn ($valor) => $criterios['maximo'] === 20 && $valor !== null
                        ? ((float) $valor < 10 ? 'nota-negativa' : 'nota-positiva')
                        : '')
                    <form id="form-notas" method="POST" action="{{ route('notas.store') }}">
                        @csrf
                        <input type="hidden" name="turma_id" value="{{ $turmaSelecionada->id }}">
                        <input type="hidden" name="disciplina_id" value="{{ request('disciplina_id') }}">
                        <input type="hidden" name="periodo" value="{{ request('periodo') }}">
                    </form>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Aluno</th>
                                    @if ($criterios['qualitativo'])
                                        <th>MAC</th>
                                        <th>Prova do professor</th>
                                        <th>Prova trimestral</th>
                                        <th>Classificação trimestral</th>
                                        <th>Apreciação descritiva</th>
                                    @else
                                        <th>MAC ({{ $criterios['escala'] }})</th>
                                        <th>Prova do professor ({{ $criterios['escala'] }})</th>
                                        <th>Prova trimestral ({{ $criterios['escala'] }})</th>
                                        <th>Exame ({{ $criterios['escala'] }})</th>
                                        <th>Média</th>
                                        <th>Classificação</th>
                                        <th>Apreciação descritiva</th>
                                    @endif
                                    <th>Situação</th>
                                    @if (in_array(Auth::user()->perfil, ['admin', 'direcao']))
                                        <th>Pauta</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($matriculas as $matricula)
                                    @php($nota = $notas->get($matricula->id))
                                    @php($notaBloqueada = $pautaBloqueada || (bool) $nota?->bloqueado)
                                    <tr>
                                        <td>
                                            <strong>{{ $matricula->aluno->nome_completo }}</strong>
                                            <div class="small text-muted">{{ $matricula->aluno->numero_matricula }}</div>
                                            @if ($criterios['qualitativo'] && $nota && collect([$nota->mac, $nota->prova_professor, $nota->prova_trimestral, $nota->exame])->contains(fn ($valor) => $valor !== null))
                                                <div class="small text-warning-emphasis">
                                                    Registo anterior (escala 0–20, mantido): MAC {{ $nota->mac ?? '—' }},
                                                    prova do professor {{ $nota->prova_professor ?? '—' }},
                                                    prova trimestral {{ $nota->prova_trimestral ?? '—' }},
                                                    exame {{ $nota->exame ?? '—' }}.
                                                </div>
                                            @endif
                                        </td>
                                        @if ($criterios['qualitativo'])
                                            @foreach ([
                                                'mac_qualitativa' => 'MAC',
                                                'prova_professor_qualitativa' => 'Prova do professor',
                                                'prova_trimestral_qualitativa' => 'Prova trimestral',
                                            ] as $campo => $rotulo)
                                                <td>
                                                    <select form="form-notas"
                                                            name="notas[{{ $matricula->id }}][{{ $campo }}]"
                                                            class="form-select form-select-sm"
                                                            aria-label="{{ $rotulo }} de {{ $matricula->aluno->nome_completo }}"
                                                            @disabled($notaBloqueada)>
                                                        <option value="">—</option>
                                                        @foreach (\App\Services\CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS as $valor => $texto)
                                                            <option value="{{ $valor }}" @selected(old("notas.{$matricula->id}.{$campo}", $nota?->$campo) === $valor)>
                                                                {{ $texto }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                            @endforeach
                                            <td>
                                                <select form="form-notas"
                                                        name="notas[{{ $matricula->id }}][classificacao_qualitativa]"
                                                        class="form-select form-select-sm"
                                                        aria-label="Classificação trimestral de {{ $matricula->aluno->nome_completo }}"
                                                        @disabled($notaBloqueada)>
                                                    <option value="">Seleciona</option>
                                                    @foreach (\App\Services\CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS as $valor => $texto)
                                                        <option value="{{ $valor }}" @selected(old("notas.{$matricula->id}.classificacao_qualitativa", $nota?->classificacao_qualitativa) === $valor)>
                                                            {{ $texto }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @else
                                            @foreach (['mac' => 'MAC', 'prova_professor' => 'Prova do professor', 'prova_trimestral' => 'Prova trimestral', 'exame' => 'Exame'] as $campo => $rotulo)
                                                <td>
                                                    <input
                                                        form="form-notas"
                                                        type="number"
                                                        name="notas[{{ $matricula->id }}][{{ $campo }}]"
                                                        class="form-control form-control-sm nota-input {{ $classeCorNota(old("notas.{$matricula->id}.{$campo}", $nota?->$campo)) }}"
                                                        min="{{ $criterios['minimo'] }}" max="{{ $criterios['maximo'] }}" step="0.01"
                                                        value="{{ old("notas.{$matricula->id}.{$campo}", $nota?->$campo) }}"
                                                        aria-label="{{ $rotulo }} de {{ $matricula->aluno->nome_completo }}"
                                                        @disabled($notaBloqueada)
                                                    >
                                                </td>
                                            @endforeach
                                            <td>
                                                @if ($nota?->media_final !== null)
                                                    <strong class="{{ $classeCorNota($nota->media_final) }}">{{ number_format((float) $nota->media_final, 0, ',', '.') }}</strong>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($nota?->classificacao_qualitativa)
                                                    {{ \App\Services\CalculadoraNotas::nomeClassificacao($nota->classificacao_qualitativa) }}
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        @endif
                                        <td>
                                            <textarea form="form-notas"
                                                      name="notas[{{ $matricula->id }}][apreciacao_descritiva]"
                                                      class="form-control form-control-sm"
                                                      rows="1" maxlength="2000"
                                                      aria-label="Apreciação descritiva de {{ $matricula->aluno->nome_completo }}"
                                                      @disabled($notaBloqueada)>{{ old("notas.{$matricula->id}.apreciacao_descritiva", $nota?->apreciacao_descritiva) }}</textarea>
                                        </td>
                                        <td>
                                            @php($situacaoExibida = $criterios['qualitativo'] && $nota?->classificacao_qualitativa
                                                ? (in_array($nota->classificacao_qualitativa, ['excelente', 'bom', 'suficiente'], true) ? 'aprovado' : 'reprovado')
                                                : $nota?->situacao)
                                            @if ($situacaoExibida === 'aprovado')
                                                <span class="badge text-bg-success">Aprovado</span>
                                            @elseif ($situacaoExibida === 'reprovado')
                                                <span class="badge text-bg-danger">Reprovado</span>
                                            @else
                                                <span class="text-muted">Por concluir</span>
                                            @endif
                                        </td>
                                        @if (in_array(Auth::user()->perfil, ['admin', 'direcao']))
                                            <td>
                                                @if ($nota)
                                                    <form method="POST" action="{{ route('notas.bloqueio', $nota) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="btn btn-sm {{ $nota->bloqueado ? 'btn-outline-success' : 'btn-outline-secondary' }}"
                                                                type="submit">
                                                            {{ $nota->bloqueado ? 'Desbloquear' : 'Bloquear' }}
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    {{-- ✅ BOTÕES DE AÇÃO (Guardar + PDF) --}}
                    <div class="d-flex gap-2 mt-3">
                        <button form="form-notas" type="submit" class="btn btn-primary" @disabled($pautaBloqueada)>
                            <i class="bi bi-save"></i> Guardar notas
                        </button>

                        {{-- Botão para gerar o PDF da Mini-Pauta --}}
                        @if(request('turma_id') && request('disciplina_id') && request('periodo'))
                            <a href="{{ route('notas.pdf', ['turma_id' => request('turma_id'), 'disciplina_id' => request('disciplina_id'), 'periodo' => request('periodo')]) }}" 
                               target="_blank" 
                               class="btn btn-danger">
                                <i class="bi bi-file-earmark-pdf"></i> Imprimir Mini-Pauta (PDF)
                            </a>
                        @endif
                    </div>

                @else
                    <p class="text-center text-muted py-3 mb-0">Não há alunos com matrícula activa nesta turma.</p>
                @endif
            </div>
        </div>
    @endif

    <style>
        .nota-negativa {
            color: #d32f2f !important;
            font-weight: 700;
        }

        .nota-positiva {
            color: #1565c0 !important;
            font-weight: 700;
        }
    </style>

    <script>
        const notaMaxima = @json($criterios['maximo'] ?? null);
        const actualizarCorNota = (campo) => {
            if (notaMaxima !== 20) return;

            const valor = Number(campo.value);
            campo.classList.toggle('nota-negativa', campo.value !== '' && valor < 10);
            campo.classList.toggle('nota-positiva', campo.value !== '' && valor >= 10);
        };

        document.querySelectorAll('.nota-input').forEach((campo) => {
            actualizarCorNota(campo);
            campo.addEventListener('input', () => actualizarCorNota(campo));
        });

        const turmaSelect = document.getElementById('turma_id');
        turmaSelect?.addEventListener('change', () => {
            const url = new URL(window.location.href);
            url.searchParams.set('turma_id', turmaSelect.value);
            url.searchParams.delete('disciplina_id');
            url.searchParams.delete('periodo');
            window.location.href = url.toString();
        });
    </script>
</x-app-layout>