<x-app-layout>
    @php
        $ordemClasseAtual = (int) ($turmaSelecionada->classe->ordem ?? 0);
        $isClasseExame    = $turmaSelecionada && in_array($ordemClasseAtual, [6, 9, 12], true);
        $periodoAtual     = request('periodo');
        $mostrarExame     = $temExame;
        $mostrarFinal     = $periodoAtual === '3_trimestre' && $criterios && ! $criterios['qualitativo'];
        $rotuloFinal      = $temExame ? 'MFED' : 'MFD';

        $ehDirecao = in_array(Auth::user()->perfil, ['admin', 'direcao'], true);

        $notaPositiva = $criterios['aprovacao'] ?? 10;
        $classCor = function ($v) use ($notaPositiva) {
            if ($v === null || $v === '') return '';
            return (float) $v < $notaPositiva ? 'nota-negativa' : 'nota-positiva';
        };

        $linkAvaliacoes = fn ($matriculaId = null) => route('avaliacoes.index', [
            'turma_id'      => request('turma_id'),
            'disciplina_id' => request('disciplina_id'),
            'periodo'       => request('periodo'),
            'matricula_id'  => $matriculaId,
        ]);
    @endphp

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

    @if ($criterios)
        <div class="alert alert-info">
            <strong>Critérios para {{ $turmaSelecionada->classe->nome }}:</strong>
            @if ($criterios['qualitativo'])
                registo qualitativo e descritivo, sem média numérica.
            @else
                escala de {{ $criterios['escala'] }} valores. Média trimestral =
                <strong>(MAC + Prova do professor + Prova trimestral) / 3</strong>,
                arredondada à unidade. Aprovação a partir de {{ $criterios['aprovacao'] }}.
                @if ($isClasseExame)
                    <br>
                    <strong>Classe de exame:</strong> nas disciplinas com Exame Nacional, no 3.º trimestre,
                    <strong>{{ $ordemClasseAtual === 12 ? 'MFED = 0,5 × MT3 + 0,5 × Exame' : 'MFED = 0,6 × MT3 + 0,4 × Exame' }}</strong>;
                    nas restantes, <strong>MFD = (MT1 + MT2 + MT3) / 3</strong>.
                    As disciplinas com exame definem-se em <em>Disciplinas</em>.
                @endif
                <br>
                <small class="text-muted">
                    <i class="bi bi-info-circle"></i>
                    O <strong>MAC</strong> é calculado automaticamente na página
                    <em>Avaliações Contínuas</em> — não pode ser editado à mão aqui.
                </small>
            @endif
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
                Ainda não tens disciplinas atribuídas nesta turma.
            @else
                Não encontrámos disciplinas para esta classe/curso.
            @endif
        </div>
    @endif

    @if (request()->filled('turma_id') && request()->filled('disciplina_id') && request()->filled('periodo'))
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    {{ $turmaSelecionada->nome }} ·
                    {{ $disciplinas->firstWhere('id', (int) request('disciplina_id'))?->nome }} ·
                    {{ str_replace('_', ' ', ucfirst(request('periodo'))) }}
                </h5>
                <div class="d-flex gap-2 align-items-center">
                    <span class="badge {{ $pautaBloqueada ? 'text-bg-warning' : 'text-bg-secondary' }}">
                        {{ $pautaBloqueada ? 'Pauta fechada' : $matriculas->count().' aluno(s)' }}
                    </span>
                    @if ($ehDirecao)
                        <form method="POST" action="{{ route('notas.pauta.fechamento') }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="turma_id" value="{{ $turmaSelecionada->id }}">
                            <input type="hidden" name="disciplina_id" value="{{ request('disciplina_id') }}">
                            <input type="hidden" name="periodo" value="{{ request('periodo') }}">
                            <input type="hidden" name="bloqueado" value="{{ $pautaBloqueada ? 0 : 1 }}">
                            <button type="submit" class="btn btn-sm {{ $pautaBloqueada ? 'btn-outline-success' : 'btn-outline-warning' }}">
                                {{ $pautaBloqueada ? 'Reabrir pauta' : 'Fechar pauta' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
            <div class="card-body">

                @if ($pautaBloqueada)
                    <div class="alert alert-warning">Esta pauta está fechada.</div>
                @endif

                @if ($matriculas->isEmpty())
                    <p class="text-center text-muted py-3 mb-0">Não há alunos com matrícula activa.</p>
                @else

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
                                    @else
                                        <th>MAC ({{ $criterios['escala'] }})</th>
                                        <th>Prova do professor ({{ $criterios['escala'] }})</th>
                                        <th>Prova trimestral ({{ $criterios['escala'] }})</th>

                                        @if ($mostrarExame)
                                            <th>Exame ({{ $criterios['escala'] }})</th>
                                        @endif

                                        <th>Média Trim.</th>

                                        @if ($mostrarFinal)
                                            <th>{{ $rotuloFinal }}</th>
                                        @endif

                                        <th>Classificação</th>
                                    @endif

                                    <th>Apreciação</th>
                                    <th>Situação</th>

                                    @if ($ehDirecao)
                                        <th>Pauta</th>
                                    @endif
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($matriculas as $matricula)
                                    @php
                                        $nota          = $notas->get($matricula->id);
                                        $notaBloqueada = $pautaBloqueada || (bool) $nota?->bloqueado;

                                        $mediaFinal = $mostrarFinal ? ($mediasFinais->get($matricula->id)['media'] ?? null) : null;
                                        $porRecurso = $mostrarFinal && ($mediasFinais->get($matricula->id)['recurso'] ?? false);

                                        $situacaoExibida = null;
                                        if ($criterios['qualitativo'] && $nota && $nota->classificacao_qualitativa) {
                                            $situacaoExibida = in_array($nota->classificacao_qualitativa, ['excelente', 'bom', 'suficiente'], true)
                                                ? 'aprovado' : 'reprovado';
                                        } elseif ($mostrarFinal) {
                                            // No 3.º trimestre a situação é a da média final, não a do trimestre.
                                            $situacaoExibida = $mediaFinal === null
                                                ? null
                                                : ($mediaFinal >= $notaPositiva ? 'aprovado' : 'reprovado');
                                        } elseif ($nota) {
                                            $situacaoExibida = $nota->situacao;
                                        }
                                    @endphp

                                    <tr>
                                        <td>
                                            <strong>{{ $matricula->aluno->nome_completo }}</strong>
                                            <div class="small text-muted">{{ $matricula->aluno->numero_matricula }}</div>
                                        </td>

                                        {{-- ---------- BLOCO QUALITATIVO ---------- --}}
                                        @if ($criterios['qualitativo'])
                                            <td>
                                                <select form="form-notas" name="notas[{{ $matricula->id }}][mac_qualitativa]" class="form-select form-select-sm" {{ $notaBloqueada ? 'disabled' : '' }}>
                                                    <option value="">—</option>
                                                    @foreach (\App\Services\CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS as $v => $t)
                                                        <option value="{{ $v }}" {{ old("notas.{$matricula->id}.mac_qualitativa", $nota?->mac_qualitativa) === $v ? 'selected' : '' }}>{{ $t }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <select form="form-notas" name="notas[{{ $matricula->id }}][prova_professor_qualitativa]" class="form-select form-select-sm" {{ $notaBloqueada ? 'disabled' : '' }}>
                                                    <option value="">—</option>
                                                    @foreach (\App\Services\CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS as $v => $t)
                                                        <option value="{{ $v }}" {{ old("notas.{$matricula->id}.prova_professor_qualitativa", $nota?->prova_professor_qualitativa) === $v ? 'selected' : '' }}>{{ $t }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <select form="form-notas" name="notas[{{ $matricula->id }}][prova_trimestral_qualitativa]" class="form-select form-select-sm" {{ $notaBloqueada ? 'disabled' : '' }}>
                                                    <option value="">—</option>
                                                    @foreach (\App\Services\CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS as $v => $t)
                                                        <option value="{{ $v }}" {{ old("notas.{$matricula->id}.prova_trimestral_qualitativa", $nota?->prova_trimestral_qualitativa) === $v ? 'selected' : '' }}>{{ $t }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <select form="form-notas" name="notas[{{ $matricula->id }}][classificacao_qualitativa]" class="form-select form-select-sm" {{ $notaBloqueada ? 'disabled' : '' }}>
                                                    <option value="">Seleciona</option>
                                                    @foreach (\App\Services\CalculadoraNotas::CLASSIFICACOES_QUALITATIVAS as $v => $t)
                                                        <option value="{{ $v }}" {{ old("notas.{$matricula->id}.classificacao_qualitativa", $nota?->classificacao_qualitativa) === $v ? 'selected' : '' }}>{{ $t }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @endif

                                        {{-- ---------- BLOCO NUMÉRICO ---------- --}}
                                        @if (!$criterios['qualitativo'])

                                            {{-- ✅ MAC: só leitura (calculado nas Avaliações Contínuas) --}}
                                            <td class="text-center">
                                                @if ($nota?->mac !== null)
                                                    <strong class="{{ $classCor($nota->mac) }} fs-6">{{ $nota->mac }}</strong>
                                                    <div class="small">
                                                        <a href="{{ $linkAvaliacoes($matricula->id) }}" class="text-decoration-none">
                                                            <i class="bi bi-list-check"></i> ver
                                                        </a>
                                                    </div>
                                                @else
                                                    <a href="{{ $linkAvaliacoes($matricula->id) }}" class="btn btn-sm btn-outline-primary">
                                                        Lançar
                                                    </a>
                                                @endif
                                            </td>

                                            <td>
                                                <input form="form-notas" type="number" name="notas[{{ $matricula->id }}][prova_professor]"
                                                    class="form-control form-control-sm nota-input {{ $classCor(old("notas.{$matricula->id}.prova_professor", $nota?->prova_professor)) }}"
                                                    min="{{ $criterios['minimo'] }}" max="{{ $criterios['maximo'] }}" step="0.01"
                                                    value="{{ old("notas.{$matricula->id}.prova_professor", $nota?->prova_professor) }}"
                                                    {{ $notaBloqueada ? 'disabled' : '' }}>
                                            </td>
                                            <td>
                                                <input form="form-notas" type="number" name="notas[{{ $matricula->id }}][prova_trimestral]"
                                                    class="form-control form-control-sm nota-input {{ $classCor(old("notas.{$matricula->id}.prova_trimestral", $nota?->prova_trimestral)) }}"
                                                    min="{{ $criterios['minimo'] }}" max="{{ $criterios['maximo'] }}" step="0.01"
                                                    value="{{ old("notas.{$matricula->id}.prova_trimestral", $nota?->prova_trimestral) }}"
                                                    {{ $notaBloqueada ? 'disabled' : '' }}>
                                            </td>
                                        @endif

                                        {{-- ---------- BLOCO EXAME ---------- --}}
                                        @if ($mostrarExame)
                                            <td>
                                                <input form="form-notas" type="number" name="notas[{{ $matricula->id }}][exame]"
                                                    class="form-control form-control-sm nota-input {{ $classCor(old("notas.{$matricula->id}.exame", $nota?->exame)) }}"
                                                    min="{{ $criterios['minimo'] }}" max="{{ $criterios['maximo'] }}" step="0.01"
                                                    value="{{ old("notas.{$matricula->id}.exame", $nota?->exame) }}"
                                                    {{ $notaBloqueada ? 'disabled' : '' }}>
                                            </td>
                                        @endif

                                        {{-- ---------- BLOCO MÉDIA ---------- --}}
                                        @if (!$criterios['qualitativo'])
                                            <td>
                                                @if ($nota?->media_final !== null)
                                                    <strong class="{{ $classCor($nota->media_final) }}">{{ number_format((float) $nota->media_final, 0, ',', '.') }}</strong>
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        @endif

                                        {{-- ---------- BLOCO MÉDIA FINAL ---------- --}}
                                        @if ($mostrarFinal)
                                            <td>
                                                @if ($mediaFinal !== null)
                                                    <strong class="{{ $classCor($mediaFinal) }}">{{ number_format($mediaFinal, 0, ',', '.') }}</strong>
                                                    @if ($porRecurso)<span class="badge text-bg-info">Recurso</span>@endif
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        @endif

                                        {{-- ---------- BLOCO CLASSIFICAÇÃO ---------- --}}
                                        @if (!$criterios['qualitativo'])
                                            <td>
                                                @if ($nota?->classificacao_qualitativa)
                                                    {{ \App\Services\CalculadoraNotas::nomeClassificacao($nota->classificacao_qualitativa) }}
                                                @else
                                                    <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                        @endif

                                        {{-- ---------- APRECIAÇÃO ---------- --}}
                                        <td>
                                            <textarea form="form-notas" name="notas[{{ $matricula->id }}][apreciacao_descritiva]"
                                                class="form-control form-control-sm" rows="1" maxlength="2000"
                                                {{ $notaBloqueada ? 'disabled' : '' }}>{{ old("notas.{$matricula->id}.apreciacao_descritiva", $nota?->apreciacao_descritiva) }}</textarea>
                                        </td>

                                        {{-- ---------- SITUAÇÃO ---------- --}}
                                        <td>
                                            @if ($situacaoExibida === 'aprovado')
                                                <span class="badge text-bg-success">Aprovado</span>
                                            @elseif ($situacaoExibida === 'reprovado')
                                                <span class="badge text-bg-danger">Reprovado</span>
                                            @else
                                                <span class="text-muted">Por concluir</span>
                                            @endif
                                        </td>

                                        {{-- ---------- BOTÃO PAUTA ---------- --}}
                                        @if ($ehDirecao)
                                            <td>
                                                @if ($nota)
                                                    <form method="POST" action="{{ route('notas.bloqueio', $nota) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button class="btn btn-sm {{ $nota->bloqueado ? 'btn-outline-success' : 'btn-outline-secondary' }}" type="submit">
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

                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button form="form-notas" type="submit" class="btn btn-primary" {{ $pautaBloqueada ? 'disabled' : '' }}>
                            <i class="bi bi-save"></i> Guardar notas
                        </button>

                        <a href="{{ $linkAvaliacoes() }}" class="btn btn-outline-primary">
                            <i class="bi bi-list-check"></i> Avaliações Contínuas
                        </a>

                        <a href="{{ route('notas.pdf', ['turma_id' => request('turma_id'), 'disciplina_id' => request('disciplina_id'), 'periodo' => request('periodo')]) }}"
                           target="_blank" class="btn btn-danger">
                            <i class="bi bi-file-earmark-pdf"></i> Imprimir Mini-Pauta (PDF)
                        </a>
                    </div>

                @endif
            </div>
        </div>
    @endif

    <style>
        .nota-negativa { color: #d32f2f !important; font-weight: 700; }
        .nota-positiva { color: #1565c0 !important; font-weight: 700; }
    </style>

    <script>
        const notaPositiva = {{ $criterios['aprovacao'] ?? 'null' }};
        const actualizarCorNota = (campo) => {
            if (notaPositiva === null) return;
            const valor = Number(campo.value);
            campo.classList.toggle('nota-negativa', campo.value !== '' && valor < notaPositiva);
            campo.classList.toggle('nota-positiva', campo.value !== '' && valor >= notaPositiva);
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