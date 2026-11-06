<x-app-layout>
    <div class="mb-3">
        <h2 class="fs-4 mb-1">Pauta Final</h2>
        <p class="text-muted mb-0">
            Documento consolidado da turma, com os resultados por disciplina e trimestre, preparado para emissão em PDF.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            @foreach ($errors->all() as $erro)
                <div>{{ $erro }}</div>
            @endforeach
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('pautas.index') }}">
                <div class="row g-3 align-items-end">
                    <div class="col-md-8">
                        <label for="turma_id" class="form-label">Turma e ano lectivo</label>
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
                    <div class="col-md-4">
                        <button class="btn btn-primary w-100" type="submit">
                            <i class="bi bi-search"></i> Preparar pauta
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if ($turmaSelecionada)
        <div class="card">
            <div class="card-body">
                <h5>{{ $turmaSelecionada->nome }} · {{ $turmaSelecionada->classe->nome ?? 'Sem classe' }}</h5>
                <p class="text-muted">
                    Ano lectivo {{ $turmaSelecionada->anoLectivo->designacao ?? '—' }} ·
                    {{ $quantidadeAlunos }} aluno(s) activo(s) ·
                    {{ $quantidadeDisciplinas }} disciplina(s)
                </p>

                @if ($quantidadeDisciplinas === 0)
                    <div class="alert alert-warning mb-0">
                        Não existem disciplinas curriculares para esta classe/curso. Confirma o cadastro das disciplinas
                        antes de emitir a pauta.
                    </div>
                @elseif ($quantidadeAlunos === 0)
                    <div class="alert alert-warning mb-0">
                        Não existem matrículas activas nesta turma para o ano lectivo seleccionado.
                    </div>
                @else
                    <div class="alert alert-info">
                        A pauta apresenta as avaliações e propostas de resultado anual. A Direcção fecha os períodos e confirma
                        em lote os resultados calculáveis antes de estes serem usados na renovação. O PDF usa formato horizontal
                        A3; confirme os modelos oficiais aplicáveis antes de usar para certificação.
                    </div>
                    <a class="btn btn-danger"
                       href="{{ route('pautas.pdf', ['turma_id' => $turmaSelecionada->id]) }}">
                        <i class="bi bi-file-earmark-pdf"></i> Visualizar Pauta Final (PDF)
                    </a>
                    @if (in_array(Auth::user()->perfil, ['admin', 'direcao']))
                        <a class="btn btn-outline-primary ms-2"
                           href="{{ route('pautas.resultado-anual', ['turma_id' => $turmaSelecionada->id]) }}">
                            <i class="bi bi-list-check"></i> Ver resultados calculados
                        </a>
                    @endif
                @endif
            </div>
        </div>
    @endif
</x-app-layout>
