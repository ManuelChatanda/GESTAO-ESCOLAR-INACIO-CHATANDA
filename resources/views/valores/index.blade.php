<x-app-layout>
    <div class="row mb-3">
        <div class="col-md-8">
            <h2 class="fs-4 mb-0">💰 Configurar Valores das Taxas</h2>
            <p class="text-muted mb-0">Ano Letivo: {{ $anoActivo->designacao }}</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert alert-success">{{ session('sucesso') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <div class="alert alert-info">
                O cartão de estudante é cobrado na matrícula de alunos novos e na renovação de alunos antigos.
                Transporte e uniforme são cobrados apenas na matrícula de alunos novos.
                Informe os valores por classe; valores vazios ou iguais a zero não geram cobrança.
            </div>
            <form method="POST" action="{{ route('valores.update') }}">
                @csrf
                @method('PUT')

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="min-width: 120px;">Classe</th>
                                @foreach ($tipos as $tipo => $label)
                                    <th class="text-center" style="min-width: 130px;">
                                        {{ $label }}<br>
                                        <small class="text-muted">(Kz)</small>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($classes as $classe)
                                <tr>
                                    <td><strong>{{ $classe->nome }}</strong></td>
                                    @foreach ($tipos as $tipo => $label)
                                        @php($key = "{$classe->id}_{$tipo}")
                                        @php($valorAtual = $valores->get($key)?->valor ?? '')
                                        <td>
                                            <input type="number"
                                                   name="valores[{{ $key }}]"
                                                   value="{{ $valorAtual }}"
                                                   min="0"
                                                   step="100"
                                                   class="form-control form-control-sm text-end"
                                                   placeholder="0">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check-lg"></i> Guardar Valores
                    </button>
                    <a href="{{ route('dashboard') }}" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>