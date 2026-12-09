<?php

namespace App\Http\Controllers;

use App\Models\AberturaCaixa;
use App\Models\Despesa;
use App\Models\FechoCaixa;
use App\Models\Pagamento;
use App\Models\User;
use App\Services\FinanceiroService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceiroControlesController extends Controller
{
    private const METODOS = ['dinheiro', 'transferencia', 'multicaixa', 'deposito'];

    public function estornar(Request $request, Pagamento $pagamento, FinanceiroService $financeiro)
    {
        $dados = $request->validate([
            'valor' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999'],
            'data_pagamento' => ['required', 'date', 'before_or_equal:today'],
            'motivo' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $estorno = DB::transaction(function () use ($request, $pagamento, $dados, $financeiro) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $original = Pagamento::whereKey($pagamento->id)->lockForUpdate()->firstOrFail();
            abort_if($original->isEstorno(), 422, 'Uma devolução não pode ser processada novamente.');
            $financeiro->garantirDiaAberto(
                $request->user(),
                $dados['data_pagamento'],
                'data_pagamento',
                $original->metodo
            );

            $jaEstornadoCentimos = $original->estornos()
                ->where('tipo_movimento', 'estorno')
                ->sum(DB::raw('ABS(valor_pago)'));
            $disponivelCentimos = $financeiro->centimos($original->valor_pago)
                - $financeiro->centimos($jaEstornadoCentimos);
            $valorCentimos = $financeiro->centimos($dados['valor']);

            abort_if($disponivelCentimos <= 0, 422, 'Este recebimento já foi totalmente devolvido.');
            abort_if($valorCentimos > $disponivelCentimos, 422, 'O valor da devolução excede o saldo do recebimento.');

            $estorno = Pagamento::create([
                'mensalidade_id' => $original->mensalidade_id,
                'valor_pago' => $financeiro->valor(-$valorCentimos),
                'tipo_movimento' => 'estorno',
                'estorno_de_id' => $original->id,
                'motivo_estorno' => $dados['motivo'],
                'data_pagamento' => $dados['data_pagamento'],
                'metodo' => $original->metodo,
                'referencia' => $original->referencia,
                'registado_por' => $request->user()->id,
            ]);

            $mensalidade = $original->mensalidade()->lockForUpdate()->firstOrFail();
            $totalLiquidoCentimos = $financeiro->centimos($mensalidade->pagamentos()->sum('valor_pago'));
            $mensalidade->update([
                'estado' => $totalLiquidoCentimos >= $financeiro->centimos($mensalidade->valor)
                    ? 'pago'
                    : ($mensalidade->data_vencimento->lt(today()) ? 'atrasado' : 'pendente'),
            ]);

            return $estorno;
        });

        return redirect()
            ->route('financeiro.index', [
                'mes' => Carbon::parse($dados['data_pagamento'])->month,
                'ano' => Carbon::parse($dados['data_pagamento'])->year,
            ])
            ->with('sucesso', 'Devolução registada; o recebimento original foi preservado no histórico.');
    }

    public function conciliacao(Request $request)
    {
        $filtros = $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'estado' => ['nullable', 'in:pendentes,reconciliados'],
        ]);
        $filtros['data_inicio'] = $filtros['data_inicio'] ?? now()->startOfMonth()->toDateString();
        $filtros['data_fim'] = $filtros['data_fim'] ?? today()->toDateString();

        $movimentos = Pagamento::with([
            'mensalidade.matricula.aluno',
            'registadoPor',
            'reconciliadoPor',
            'estornoDe',
        ])
            ->whereBetween('data_pagamento', [$filtros['data_inicio'], $filtros['data_fim']])
            ->when(
                ($filtros['estado'] ?? 'pendentes') === 'reconciliados',
                fn ($query) => $query->whereNotNull('reconciliado_em'),
                fn ($query) => $query->whereNull('reconciliado_em')
            )
            ->orderByDesc('data_pagamento')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('financeiro.conciliacao', compact('movimentos', 'filtros'));
    }

    public function reconciliar(Request $request, Pagamento $pagamento)
    {
        $dados = $request->validate([
            'referencia_reconciliacao' => ['nullable', 'string', 'max:255'],
            'observacao_reconciliacao' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $pagamento, $dados) {
            $movimento = Pagamento::whereKey($pagamento->id)->lockForUpdate()->firstOrFail();
            abort_if($movimento->reconciliado_em, 422, 'Este movimento já está reconciliado.');
            $movimento->update([
                ...$dados,
                'reconciliado_em' => now(),
                'reconciliado_por' => $request->user()->id,
            ]);
        });

        return back()->with('sucesso', 'Movimento marcado como reconciliado.');
    }

    public function desfazerConciliacao(Request $request, Pagamento $pagamento)
    {
        $dados = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $pagamento, $dados) {
            $movimento = Pagamento::whereKey($pagamento->id)->lockForUpdate()->firstOrFail();
            abort_unless($movimento->reconciliado_em, 422, 'Este movimento ainda não está reconciliado.');

            $movimento->update([
                'reconciliado_em' => null,
                'reconciliado_por' => null,
                'referencia_reconciliacao' => null,
                'observacao_reconciliacao' => sprintf(
                    'Reconciliação desfeita por %s em %s. Motivo: %s',
                    $request->user()->name,
                    now()->format('Y-m-d H:i:s'),
                    $dados['motivo']
                ),
            ]);
        });

        return back()->with('sucesso', 'Reconciliação desfeita e motivo guardado na auditoria.');
    }

    public function fechoCaixa(Request $request)
    {
        $filtros = $request->validate([
            'data' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $data = $filtros['data'] ?? today()->toDateString();
        $utilizador = $request->user();
        $totais = $this->totaisDoDia($data, $utilizador);
        $abertura = AberturaCaixa::where('user_id', $utilizador->id)
            ->whereDate('data', $data)
            ->first();
        $fechosQuery = FechoCaixa::with(['utilizador', 'reabertoPor'])
            ->whereDate('data', $data)
            ->orderByDesc('sequencia');

        if (! $utilizador->isDirecao()) {
            $fechosQuery->where('user_id', $utilizador->id);
        }

        $fechos = $fechosQuery->get();
        $fechoActivo = FechoCaixa::where('user_id', $utilizador->id)
            ->whereDate('data', $data)
            ->whereNull('reaberto_em')
            ->latest('sequencia')
            ->first();

        return view('financeiro.fecho-caixa', compact(
            'data',
            'totais',
            'abertura',
            'fechos',
            'fechoActivo'
        ));
    }

    public function abrirCaixa(Request $request, FinanceiroService $financeiro)
    {
        $dados = $request->validate([
            'data' => ['required', 'date', 'before_or_equal:today', 'after_or_equal:today'],
            'dinheiro_inicial' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999'],
            'observacao' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $dados, $financeiro) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $financeiro->garantirDiaAberto($request->user(), $dados['data']);

            abort_if(
                AberturaCaixa::where('user_id', $request->user()->id)
                    ->whereDate('data', $dados['data'])
                    ->exists(),
                422,
                'O caixa já foi aberto para este operador nesta data.'
            );

            $temMovimentosEmDinheiro = Pagamento::where('registado_por', $request->user()->id)
                ->whereDate('data_pagamento', $dados['data'])
                ->where('metodo', 'dinheiro')
                ->exists()
                || Despesa::where('registado_por', $request->user()->id)
                    ->whereDate('data_despesa', $dados['data'])
                    ->where('metodo', 'dinheiro')
                    ->exists();

            abort_if(
                $temMovimentosEmDinheiro,
                422,
                'Não é possível abrir o caixa depois de já existirem movimentos em dinheiro nessa data.'
            );

            AberturaCaixa::create([
                'user_id' => $request->user()->id,
                'data' => $dados['data'],
                'dinheiro_inicial' => $dados['dinheiro_inicial'],
                'observacao' => $dados['observacao'] ?? null,
                'aberta_em' => now(),
            ]);
        });

        return redirect()->route('financeiro.fecho-caixa.index', ['data' => $dados['data']])
            ->with('sucesso', 'Abertura de caixa registada. O fundo inicial será incluído no fecho.');
    }

    public function exportarFechoCaixaPdf(Request $request, FinanceiroService $financeiro)
    {
        $filtros = $request->validate([
            'data' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $data = $filtros['data'] ?? today()->toDateString();
        $utilizador = $request->user();
        $totais = $this->totaisDoDia($data, $utilizador);
        $abertura = AberturaCaixa::where('user_id', $utilizador->id)
            ->whereDate('data', $data)
            ->first();
        $pagamentos = Pagamento::with('mensalidade.matricula.aluno')
            ->where('registado_por', $utilizador->id)
            ->whereDate('data_pagamento', $data)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $despesas = Despesa::where('registado_por', $utilizador->id)
            ->whereDate('data_despesa', $data)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $fecho = FechoCaixa::where('user_id', $utilizador->id)
            ->whereDate('data', $data)
            ->orderByDesc('sequencia')
            ->first();

        return Pdf::loadView('financeiro.fecho-caixa-pdf', compact(
            'data',
            'utilizador',
            'totais',
            'abertura',
            'pagamentos',
            'despesas',
            'fecho'
        ))
            ->setPaper('a4')
            ->download("caixa-diario-{$data}-{$utilizador->id}.pdf");
    }

    public function fecharCaixa(Request $request, FinanceiroService $financeiro)
    {
        $dados = $request->validate([
            'data' => ['required', 'date', 'before_or_equal:today'],
            'dinheiro_contado' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999'],
            'observacao' => ['nullable', 'string', 'max:2000'],
        ]);

        $fecho = DB::transaction(function () use ($request, $dados, $financeiro) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $ultimoFecho = FechoCaixa::where('user_id', $request->user()->id)
                ->whereDate('data', $dados['data'])
                ->lockForUpdate()
                ->orderByDesc('sequencia')
                ->first();
            abort_if($ultimoFecho && ! $ultimoFecho->reaberto_em, 422, 'Este caixa já está fechado. Peça a reabertura autorizada antes de fechar novamente.');

            $totais = $this->totaisDoDia($dados['data'], $request->user());
            $dinheiroEsperado = $totais['dinheiro_esperado_centimos'];
            $dinheiroContado = $financeiro->centimos($dados['dinheiro_contado']);

            return FechoCaixa::create([
                'user_id' => $request->user()->id,
                'data' => $dados['data'],
                'sequencia' => ($ultimoFecho?->sequencia ?? 0) + 1,
                'totais_sistema' => $totais['metodos'],
                'dinheiro_inicial' => $financeiro->valor($totais['dinheiro_inicial_centimos']),
                'dinheiro_esperado' => $financeiro->valor($dinheiroEsperado),
                'dinheiro_contado' => $financeiro->valor($dinheiroContado),
                'diferenca' => $financeiro->valor($dinheiroContado - $dinheiroEsperado),
                'observacao' => $dados['observacao'] ?? null,
                'fechado_em' => now(),
            ]);
        });

        return redirect()->route('financeiro.fecho-caixa.index', ['data' => $fecho->data->toDateString()])
            ->with('sucesso', 'Fecho diário registado com os totais do sistema e a diferença de caixa.');
    }

    public function reabrirCaixa(Request $request, FechoCaixa $fecho)
    {
        $dados = $request->validate([
            'motivo_reabertura' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $fecho, $dados) {
            $registo = FechoCaixa::whereKey($fecho->id)->lockForUpdate()->firstOrFail();
            abort_if($registo->reaberto_em, 422, 'Este fecho já foi reaberto.');
            $ultimoFecho = FechoCaixa::where('user_id', $registo->user_id)
                ->whereDate('data', $registo->data)
                ->lockForUpdate()
                ->orderByDesc('sequencia')
                ->first();
            abort_unless($ultimoFecho?->id === $registo->id, 422, 'Só é possível reabrir o fecho mais recente.');
            $registo->update([
                'reaberto_em' => now(),
                'reaberto_por' => $request->user()->id,
                'motivo_reabertura' => $dados['motivo_reabertura'],
            ]);
        });

        return back()->with('sucesso', 'Caixa reaberto. O registo do fecho anterior foi preservado.');
    }

    public function exportarContabilidade(Request $request, FinanceiroService $financeiro): StreamedResponse
    {
        $filtros = $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
        ]);
        $inicio = $filtros['data_inicio'] ?? now()->startOfMonth()->toDateString();
        $fim = $filtros['data_fim'] ?? today()->toDateString();

        return response()->streamDownload(function () use ($inicio, $fim, $financeiro) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, [
                'Data',
                'Movimento',
                'ID',
                'Referência original',
                'Aluno',
                'Matrícula',
                'Método',
                'Categoria',
                'Descrição',
                'Referência',
                'Valor (Kz)',
                'Operador',
            ], ';');

            Pagamento::with(['mensalidade.matricula.aluno', 'estornoDe', 'registadoPor'])
                ->whereBetween('data_pagamento', [$inicio, $fim])
                ->orderBy('id')
                ->lazyById(500)
                ->each(function (Pagamento $movimento) use ($saida, $financeiro) {
                    fputcsv($saida, [
                        $movimento->data_pagamento->format('Y-m-d'),
                        $movimento->isEstorno() ? 'Devolução' : 'Recebimento',
                        $movimento->id,
                        $movimento->estorno_de_id ?? '',
                        $this->csvSeguro($movimento->mensalidade?->matricula?->aluno?->nome_completo),
                        $this->csvSeguro($movimento->mensalidade?->matricula?->aluno?->numero_matricula),
                        $movimento->metodo,
                        $movimento->mensalidade?->tipo ?? '',
                        $this->csvSeguro($movimento->motivo_estorno ?: $movimento->mensalidade?->descricao),
                        $this->csvSeguro($movimento->referencia),
                        $financeiro->valor($financeiro->centimos($movimento->valor_pago)),
                        $this->csvSeguro($movimento->registadoPor?->name),
                    ], ';');
                });

            Despesa::with('registadoPor')
                ->whereBetween('data_despesa', [$inicio, $fim])
                ->orderBy('id')
                ->lazyById(500)
                ->each(function (Despesa $despesa) use ($saida, $financeiro) {
                    fputcsv($saida, [
                        $despesa->data_despesa->format('Y-m-d'),
                        'Despesa',
                        $despesa->id,
                        '',
                        '',
                        '',
                        $despesa->metodo,
                        $despesa->categoria,
                        $this->csvSeguro($despesa->descricao),
                        $this->csvSeguro($despesa->referencia),
                        $financeiro->valor(-$financeiro->centimos($despesa->valor)),
                        $this->csvSeguro($despesa->registadoPor?->name),
                    ], ';');
                });

            fclose($saida);
        }, "exportacao-contabilistica-{$inicio}-{$fim}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function totaisDoDia(string $data, User $utilizador): array
    {
        $totais = [];

        foreach (self::METODOS as $metodo) {
            $movimentos = Pagamento::query()
                ->where('registado_por', $utilizador->id)
                ->whereDate('data_pagamento', $data)
                ->where('metodo', $metodo)
                ->selectRaw('tipo_movimento, SUM(valor_pago) as total')
                ->groupBy('tipo_movimento')
                ->pluck('total', 'tipo_movimento');

            $recebido = (float) ($movimentos['recebimento'] ?? 0);
            $estornado = abs((float) ($movimentos['estorno'] ?? 0));
            $despesas = (float) Despesa::where('registado_por', $utilizador->id)
                ->whereDate('data_despesa', $data)
                ->where('metodo', $metodo)
                ->sum('valor');

            $recebidoCentimos = (int) round($recebido * 100);
            $estornadoCentimos = (int) round($estornado * 100);
            $despesasCentimos = (int) round($despesas * 100);
            $totais[$metodo] = [
                'recebido_centimos' => $recebidoCentimos,
                'estornado_centimos' => $estornadoCentimos,
                'despesas_centimos' => $despesasCentimos,
                'liquido_centimos' => $recebidoCentimos - $estornadoCentimos - $despesasCentimos,
            ];
        }

        $dinheiroInicialCentimos = (int) round((float) AberturaCaixa::where('user_id', $utilizador->id)
            ->whereDate('data', $data)
            ->value('dinheiro_inicial') * 100);

        return [
            'metodos' => $totais,
            'dinheiro_inicial_centimos' => $dinheiroInicialCentimos,
            'dinheiro_esperado_centimos' => $dinheiroInicialCentimos + $totais['dinheiro']['liquido_centimos'],
        ];
    }

    private function csvSeguro(?string $valor): string
    {
        $valor ??= '';

        return preg_match('/^\s*[=+\-@]/u', $valor) ? "'".$valor : $valor;
    }
}
