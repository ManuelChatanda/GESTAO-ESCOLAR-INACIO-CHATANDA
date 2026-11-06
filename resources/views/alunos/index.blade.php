<x-app-layout>
    @php
        $filtrosAtivos = collect([
            request('pesquisa'),
            request('tipo_aluno'),
            request('turma_id'),
            request('ano_lectivo_id'),
            request('estado'),
        ])->filter(fn ($valor) => filled($valor))->count();
    @endphp

    <header class="directory-heading">
        <div>
            <p class="directory-eyebrow"><i class="bi bi-people"></i> Cadastro escolar</p>
            <h1>Alunos</h1>
            <p class="text-muted mb-0">Pesquise, filtre e aceda rapidamente às operações de cada aluno.</p>
        </div>
        <a href="{{ route('alunos.create') }}" class="btn btn-primary">
            <i class="bi bi-person-plus"></i> Cadastrar aluno
        </a>
    </header>

    @if (session('sucesso'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('sucesso') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Não foi possível aplicar os filtros.</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="card directory-filter-card mb-4" aria-labelledby="student-filters-heading">
        <div class="card-body">
            <div class="directory-filter-title">
                <div>
                    <h2 id="student-filters-heading"><i class="bi bi-funnel"></i> Encontrar alunos</h2>
                    <p>Combine a pesquisa com os filtros para restringir os resultados.</p>
                </div>
                @if ($filtrosAtivos)
                    <a href="{{ route('alunos.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-x-circle"></i> Limpar filtros
                    </a>
                @endif
            </div>

            <form method="GET" action="{{ route('alunos.index') }}" class="row g-3">
                <div class="col-12 col-lg-4">
                    <label class="form-label" for="pesquisa-aluno">Pesquisa</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input id="pesquisa-aluno" type="search" name="pesquisa" value="{{ request('pesquisa') }}"
                               placeholder="Nome, matrícula ou BI" class="form-control">
                    </div>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label" for="tipo-aluno">Tipo</label>
                    <select id="tipo-aluno" name="tipo_aluno" class="form-select">
                        <option value="">Todos</option>
                        <option value="novo" @selected(request('tipo_aluno') === 'novo')>Novo</option>
                        <option value="antigo" @selected(request('tipo_aluno') === 'antigo')>Antigo</option>
                        <option value="transferido" @selected(request('tipo_aluno') === 'transferido')>Transferido</option>
                        <option value="concluinte" @selected(request('tipo_aluno') === 'concluinte')>Concluinte</option>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label" for="estado-aluno">Estado</label>
                    <select id="estado-aluno" name="estado" class="form-select">
                        <option value="">Todos</option>
                        <option value="ativo" @selected(request('estado') === 'ativo')>Activo</option>
                        <option value="transferido" @selected(request('estado') === 'transferido')>Transferido</option>
                        <option value="desistente" @selected(request('estado') === 'desistente')>Desistente</option>
                        <option value="concluido" @selected(request('estado') === 'concluido')>Concluído</option>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label" for="turma-aluno">Turma</label>
                    <select id="turma-aluno" name="turma_id" class="form-select">
                        <option value="">Todas</option>
                        @foreach ($turmas as $t)
                            <option value="{{ $t->id }}" @selected(request('turma_id') == $t->id)>
                                {{ $t->nome }} — {{ $t->anoLectivo->designacao ?? '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label class="form-label" for="ano-aluno">Ano lectivo</label>
                    <select id="ano-aluno" name="ano_lectivo_id" class="form-select">
                        <option value="">Todos</option>
                        @foreach ($anosLectivos as $a)
                            <option value="{{ $a->id }}" @selected(request('ano_lectivo_id') == $a->id)>
                                {{ $a->designacao }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> Pesquisar
                    </button>
                </div>
            </form>
        </div>
    </section>

    <form method="POST" action="{{ route('alunos.renovar-lote') }}" id="formRenovarLote">
        @csrf
        <section class="card directory-results-card">
            <div class="card-header directory-results-header">
                <div>
                    <h2>Resultados</h2>
                    <p>
                        {{ $alunos->total() }} aluno(s)
                        @if ($filtrosAtivos)
                            encontrados com os filtros aplicados
                        @else
                            registados
                        @endif
                    </p>
                </div>
                <button type="submit" id="renewSelected" class="btn btn-outline-primary" disabled
                        onclick="return confirm('Continuar para a renovação dos alunos seleccionados?')">
                    <i class="bi bi-arrow-repeat"></i> Renovar seleccionados (<span id="selectedCount">0</span>)
                </button>
            </div>

            <div class="table-responsive directory-table-wrap">
                <p class="table-scroll-hint mb-0"><i class="bi bi-arrow-left-right"></i> Em ecrãs pequenos, deslize a tabela para ver todas as acções.</p>
                <table class="table table-hover align-middle directory-table">
                    <thead>
                        <tr>
                            <th class="directory-select-cell">
                                <input type="checkbox" id="selectAll" aria-label="Seleccionar alunos desta página">
                            </th>
                            <th>Nº matrícula</th>
                            <th>Aluno</th>
                            <th>Tipo</th>
                            <th>Sexo</th>
                            <th>Estado</th>
                            <th class="text-end">Acções</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($alunos as $aluno)
                            @php
                                $tipoLabel = match ($aluno->tipo_aluno) {
                                    'novo' => 'Novo',
                                    'antigo' => 'Antigo',
                                    'transferido' => 'Transferido',
                                    'concluinte' => 'Concluinte',
                                    default => 'Não definido',
                                };
                                $estadoLabel = match ($aluno->estado) {
                                    'ativo' => 'Activo',
                                    'transferido' => 'Transferido',
                                    'desistente' => 'Desistente',
                                    'concluido' => 'Concluído',
                                    default => ucfirst($aluno->estado),
                                };
                            @endphp
                            <tr>
                                <td class="directory-select-cell">
                                    <input type="checkbox" name="alunos[]" value="{{ $aluno->id }}"
                                           aria-label="Seleccionar {{ $aluno->nome_completo }}">
                                </td>
                                <td data-label="Nº matrícula"><span class="student-number">{{ $aluno->numero_matricula }}</span></td>
                                <td data-label="Aluno">
                                    <a class="student-name" href="{{ route('alunos.show', $aluno) }}">{{ $aluno->nome_completo }}</a>
                                    <span class="student-subtitle">{{ $aluno->sexo === 'M' ? 'Masculino' : 'Feminino' }}</span>
                                </td>
                                <td data-label="Tipo">
                                    <span class="badge student-type-badge student-type-{{ $aluno->tipo_aluno }}">
                                        {{ $tipoLabel }}
                                    </span>
                                </td>
                                <td data-label="Sexo">{{ $aluno->sexo === 'M' ? 'Masculino' : 'Feminino' }}</td>
                                <td data-label="Estado">
                                    <span class="badge {{ $aluno->estado === 'ativo' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $estadoLabel }}
                                    </span>
                                </td>
                                <td data-label="Acções">
                                    <div class="student-row-actions">
                                        <a href="{{ route('alunos.show', $aluno) }}" class="btn btn-sm btn-outline-primary"
                                           aria-label="Abrir ficha de {{ $aluno->nome_completo }}" title="Abrir ficha">
                                            <i class="bi bi-person-vcard"></i><span>Ficha</span>
                                        </a>
                                        <a href="{{ route('alunos.edit', $aluno) }}" class="btn btn-sm btn-outline-secondary"
                                           aria-label="Editar {{ $aluno->nome_completo }}" title="Editar aluno">
                                            <i class="bi bi-pencil"></i><span>Editar</span>
                                        </a>
                                        @if ($aluno->estado === 'ativo')
                                            @if ($aluno->matriculas_count > 0)
                                                <a href="{{ route('matriculas.renovar.create', $aluno) }}" class="btn btn-sm btn-outline-success"
                                                   aria-label="Renovar matrícula de {{ $aluno->nome_completo }}" title="Renovar matrícula">
                                                    <i class="bi bi-arrow-repeat"></i><span>Renovar</span>
                                                </a>
                                            @else
                                                <a href="{{ route('matriculas.create', $aluno) }}" class="btn btn-sm btn-outline-success"
                                                   aria-label="Matricular {{ $aluno->nome_completo }}" title="Fazer matrícula">
                                                    <i class="bi bi-journal-plus"></i><span>Matricular</span>
                                                </a>
                                            @endif
                                        @endif
                                        <a href="{{ route('documentos-escolares.index', ['pesquisa' => $aluno->numero_matricula]) }}"
                                           class="btn btn-sm btn-outline-info" aria-label="Documentos de {{ $aluno->nome_completo }}" title="Documentos">
                                            <i class="bi bi-file-earmark-text"></i><span>Documentos</span>
                                        </a>
                                        <a href="{{ route('financeiro.alunos.extrato', $aluno) }}" class="btn btn-sm btn-outline-warning"
                                           aria-label="Extrato financeiro de {{ $aluno->nome_completo }}" title="Extrato financeiro">
                                            <i class="bi bi-cash-stack"></i><span>Extrato</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="directory-empty-state">
                                        <span><i class="bi bi-search"></i></span>
                                        <strong>{{ $filtrosAtivos ? 'Nenhum aluno corresponde à pesquisa.' : 'Ainda não há alunos registados.' }}</strong>
                                        <p>{{ $filtrosAtivos ? 'Tente alterar ou limpar os filtros para ver mais resultados.' : 'Cadastre o primeiro aluno para começar.' }}</p>
                                        @if ($filtrosAtivos)
                                            <a href="{{ route('alunos.index') }}" class="btn btn-sm btn-outline-primary">Limpar filtros</a>
                                        @else
                                            <a href="{{ route('alunos.create') }}" class="btn btn-sm btn-primary">Cadastrar aluno</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer directory-pagination">
                <span class="small text-muted">
                    @if ($alunos->total())
                        A mostrar {{ $alunos->firstItem() }}–{{ $alunos->lastItem() }} de {{ $alunos->total() }}
                    @else
                        0 resultados
                    @endif
                </span>
                {{ $alunos->links() }}
            </div>
        </section>
    </form>

    <script>
        const selectAll = document.getElementById('selectAll');
        const checkboxes = [...document.querySelectorAll('#formRenovarLote input[name="alunos[]"]')];
        const renewButton = document.getElementById('renewSelected');
        const selectedCount = document.getElementById('selectedCount');

        const updateSelection = () => {
            const selected = checkboxes.filter((checkbox) => checkbox.checked).length;
            selectedCount.textContent = selected;
            renewButton.disabled = selected === 0;
            if (selectAll) {
                selectAll.checked = checkboxes.length > 0 && selected === checkboxes.length;
                selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
            }
        };

        selectAll?.addEventListener('change', () => {
            checkboxes.forEach((checkbox) => {
                checkbox.checked = selectAll.checked;
            });
            updateSelection();
        });
        checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
    </script>
</x-app-layout>
