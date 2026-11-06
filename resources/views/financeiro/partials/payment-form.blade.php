<form method="POST" action="{{ route('financeiro.pagamentos.store', $mensalidade) }}"
      class="finance-payment-form mt-2 p-3 border rounded">
    @csrf
    <p class="small text-muted mb-2">
        Saldo por pagar: <strong>{{ $formatarAOA($saldo) }}</strong>
    </p>
    <label class="form-label small" for="valor_pago_{{ $mensalidade->id }}">
        Valor recebido (Kz)
    </label>
    <input class="form-control form-control-sm mb-2" type="number" name="valor_pago"
           id="valor_pago_{{ $mensalidade->id }}"
           min="0.01" max="{{ number_format($saldo / 100, 2, '.', '') }}"
           step="0.01" required>

    <label class="form-label small" for="data_pagamento_{{ $mensalidade->id }}">Data do recebimento</label>
    <input class="form-control form-control-sm mb-2" type="date" name="data_pagamento"
           id="data_pagamento_{{ $mensalidade->id }}"
           value="{{ today()->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" required>

    <label class="form-label small" for="metodo_{{ $mensalidade->id }}">Forma de pagamento</label>
    <select class="form-select form-select-sm mb-2" id="metodo_{{ $mensalidade->id }}" name="metodo" required>
        <option value="">Escolha uma forma</option>
        @foreach ($metodosPagamento as $metodo)
            <option value="{{ $metodo }}">{{ $rotulosMetodos[$metodo] }}</option>
        @endforeach
    </select>

    <label class="form-label small" for="referencia_{{ $mensalidade->id }}">
        Referência ou comprovativo (opcional)
    </label>
    <input class="form-control form-control-sm mb-3" name="referencia"
           id="referencia_{{ $mensalidade->id }}"
           placeholder="Referência/comprovativo" maxlength="255">

    <button class="btn btn-sm btn-success w-100" type="submit">
        <i class="bi bi-check2-circle"></i> Guardar recebimento
    </button>
</form>
