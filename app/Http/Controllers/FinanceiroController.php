<?php

namespace App\Http\Controllers;

use App\Models\Despesa;
use App\Models\Aluno;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Pagamento;
use App\Models\Turma;
use App\Services\FinanceiroService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FinanceiroController extends Controller
{
    private const METODOS_PAGAMENTO = ['dinheiro', 'transferencia', 'multicaixa', 'deposito'];

    private const CATEGORIAS_DESPESA = [
        'salarios' => 'Salários e honorários',
        'agua_luz' => 'Água e energia',
        'material_escolar' => 'Material escolar',
        'manutencao' => 'Manutenção e reparações',
        'alimentacao' => 'Alimentação',
        'transporte' => 'Transporte',
        'servicos' => 'Serviços e comunicações',
        'impostos' => 'Impostos e taxas',
        'outros' => 'Outras despesas',
    ];

    public function index(Request $request, FinanceiroService $financeiro)
    {
        $filtros = $request->validate([
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'ano' => ['nullable', 'integer', 'between:2000,2100'],
            'tipo' => ['nullable', 'string', 'in:propina,taxa'],
        ]);

        $mes = (int) ($filtros['mes'] ?? now()->month);
        $ano = (int) ($filtros['ano'] ?? now()->year);
        $tipoFiltro = $filtros['tipo'] ?? null;

        $inicio = sprintf('%04d-%02d-01', $ano, $mes);
        $fim = Carbon::parse($inicio)->endOfMonth()->toDateString();

        // Total recebido (respeitando o filtro)
        $totalRecebidoCentimos = $financeiro->centimos(
            Pagamento::whereBetween('data_pagamento', [$inicio, $fim])
                ->when($tipoFiltro === 'propina', fn($q) => $q->whereHas('mensalidade', fn($m) => $m->where('tipo', 'propina')))
                ->when($tipoFiltro === 'taxa', fn($q) => $q->whereHas('mensalidade', fn($m) => $m->where('tipo', '!=', 'propina')))
                ->sum('valor_pago')
        );

        $totalDespesasCentimos = $financeiro->centimos(
            Despesa::whereBetween('data_despesa', [$inicio, $fim])->sum('valor')
        );

        // Dívidas em aberto (respeitando o filtro)
        $abertas = $financeiro->dividasAbertas()
            ->when($tipoFiltro === 'propina', fn($q) => $q->where('tipo', 'propina'))
            ->when($tipoFiltro === 'taxa', fn($q) => $q->where('tipo', '!=', 'propina'))
            ->withSum('pagamentos', 'valor_pago')
            ->get();

        $mensalidadesEmAberto = $abertas->filter(fn (Mensalidade $mensalidade) =>
            $financeiro->saldoCentimos($mensalidade->valor, $mensalidade->pagamentos_sum_valor_pago ?? 0) > 0
        );
        $saldoEmAbertoCentimos = $mensalidadesEmAberto->sum(fn (Mensalidade $mensalidade) =>
            $financeiro->saldoCentimos($mensalidade->valor, $mensalidade->pagamentos_sum_valor_pago ?? 0)
        );
        $quantidadeAtrasadas = $mensalidadesEmAberto->filter(
            fn (Mensalidade $mensalidade) => $mensalidade->data_vencimento->lt(today())
        )->count();

        // Lista de mensalidades do mês (respeitando o filtro)
        $mensalidades = Mensalidade::with(['matricula.aluno', 'matricula.turma.classe'])
            ->when($tipoFiltro === 'propina', fn($q) => $q->where('tipo', 'propina'))
            ->when($tipoFiltro === 'taxa', fn($q) => $q->where('tipo', '!=', 'propina'))
            ->withSum('pagamentos', 'valor_pago')
            ->where('mes', $mes)
            ->where('ano', $ano)
            ->orderBy('data_vencimento')
            ->paginate(20, ['*'], 'mensalidades')
            ->withQueryString();
            
        foreach ($mensalidades as $mensalidade) {
            $mensalidade->saldo_centimos = $financeiro->saldoCentimos(
                $mensalidade->valor,
                $mensalidade->pagamentos_sum_valor_pago ?? 0
            );
        }

        // Lista de dívidas abertas (respeitando o filtro)
        $dividasAbertas = $financeiro->dividasAbertas()
            ->when($tipoFiltro === 'propina', fn($q) => $q->where('tipo', 'propina'))
            ->when($tipoFiltro === 'taxa', fn($q) => $q->where('tipo', '!=', 'propina'))
            ->with(['matricula.aluno', 'matricula.turma.classe'])
            ->withSum('pagamentos', 'valor_pago')
            ->orderBy('data_vencimento')
            ->orderBy('id')
            ->paginate(20, ['*'], 'dividas')
            ->withQueryString();
            
        foreach ($dividasAbertas as $divida) {
            $divida->saldo_centimos = $financeiro->saldoCentimos(
                $divida->valor,
                $divida->pagamentos_sum_valor_pago ?? 0
            );
        }

        // ✅ NOVO: Enviar a lista de alunos para o JavaScript do formulário
        $matriculasAtivas = Matricula::with('aluno')->where('estado', 'ativa')->get();

        return view('financeiro.index', [
            'mes' => $mes,
            'ano' => $ano,
            'tipoFiltro' => $tipoFiltro,
            'meses' => [
                1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
            ],
            'metodosPagamento' => self::METODOS_PAGAMENTO,
            'categoriasDespesa' => self::CATEGORIAS_DESPESA,
            'totalRecebidoCentimos' => $totalRecebidoCentimos,
            'totalDespesasCentimos' => $totalDespesasCentimos,
            'saldoEmAbertoCentimos' => $saldoEmAbertoCentimos,
            'quantidadeEmAberto' => $mensalidadesEmAberto->count(),
            'quantidadeAtrasadas' => $quantidadeAtrasadas,
            'mensalidades' => $mensalidades,
            'dividasAbertas' => $dividasAbertas,
            'pagamentosRecentes' => Pagamento::with(['mensalidade.matricula.aluno', 'registadoPor'])
                ->whereBetween('data_pagamento', [$inicio, $fim])
                ->orderByDesc('data_pagamento')->orderByDesc('id')->limit(10)->get(),
            'despesasRecentes' => Despesa::with('registadoPor')
                ->whereBetween('data_despesa', [$inicio, $fim])
                ->orderByDesc('data_despesa')->orderByDesc('id')->limit(10)->get(),
            'turmas' => Turma::with(['classe', 'anoLectivo'])->orderBy('nome')->get(),
            'matriculasAtivas' => $matriculasAtivas, // ✅ Nova variável
            'financeiro' => $financeiro,
        ]);
    }

    public function extratoAluno(Request $request, Aluno $aluno, FinanceiroService $financeiro)
    {
        $filtros = $request->validate([
            'ano_lectivo_id' => ['nullable', 'integer'],
        ]);
        $matriculas = $aluno->matriculas()->with(['anoLectivo', 'turma.classe'])->get();
        $anosLectivos = $matriculas
            ->pluck('anoLectivo')
            ->filter()
            ->unique('id')
            ->sortByDesc('data_inicio')
            ->values();

        $anoSelecionado = isset($filtros['ano_lectivo_id'])
            ? $anosLectivos->firstWhere('id', (int) $filtros['ano_lectivo_id'])
            : ($anosLectivos->firstWhere('ativo', true) ?? $anosLectivos->first());
        $matriculaSelecionada = $anoSelecionado
            ? $matriculas->firstWhere('ano_lectivo_id', $anoSelecionado->id)
            : null;

        abort_if(isset($filtros['ano_lectivo_id']) && ! $anoSelecionado, 404);

        $mensalidades = collect();
        $totalCobradoCentimos = 0;
        $totalPagoCentimos = 0;
        $saldoEmAbertoCentimos = 0;
        $quantidadeAtrasadas = 0;

        if ($anoSelecionado) {
            $idsMatriculas = $matriculas
                ->where('ano_lectivo_id', $anoSelecionado->id)
                ->pluck('id');

            $mensalidades = Mensalidade::with([
                'pagamentos' => fn ($query) => $query->orderBy('data_pagamento')->orderBy('id'),
            ])
                ->withSum('pagamentos', 'valor_pago')
                ->whereIn('matricula_id', $idsMatriculas)
                ->orderBy('ano')
                ->orderBy('mes')
                ->orderBy('data_vencimento')
                ->get();

            foreach ($mensalidades as $mensalidade) {
                $valorCentimos = $financeiro->centimos($mensalidade->valor);
                $pagoCentimos = $financeiro->centimos($mensalidade->pagamentos_sum_valor_pago ?? 0);
                $saldoCentimos = $mensalidade->estado === 'isento'
                    ? 0
                    : $financeiro->saldoCentimos($mensalidade->valor, $mensalidade->pagamentos_sum_valor_pago ?? 0);

                $mensalidade->pago_centimos = $pagoCentimos;
                $mensalidade->saldo_centimos = $saldoCentimos;
                $mensalidade->estado_extrato = $mensalidade->estado === 'isento'
                    ? 'isento'
                    : ($saldoCentimos === 0
                        ? 'pago'
                        : ($mensalidade->data_vencimento->lt(today())
                            ? 'atrasado'
                            : ($pagoCentimos > 0 ? 'parcial' : 'pendente')));

                if ($mensalidade->estado !== 'isento') {
                    $totalCobradoCentimos += $valorCentimos;
                    $saldoEmAbertoCentimos += $saldoCentimos;
                    $quantidadeAtrasadas += $mensalidade->estado_extrato === 'atrasado' ? 1 : 0;
                }

                $totalPagoCentimos += $pagoCentimos;
            }
        }

        return view('financeiro.extrato-aluno', [
            'aluno' => $aluno,
            'anosLectivos' => $anosLectivos,
            'anoSelecionado' => $anoSelecionado,
            'matriculaSelecionada' => $matriculaSelecionada,
            'mensalidades' => $mensalidades,
            'meses' => [
                1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
                5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
                9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
            ],
            'totalCobradoCentimos' => $totalCobradoCentimos,
            'totalPagoCentimos' => $totalPagoCentimos,
            'saldoEmAbertoCentimos' => $saldoEmAbertoCentimos,
            'quantidadeAtrasadas' => $quantidadeAtrasadas,
            'financeiro' => $financeiro,
        ]);
    }

    /**
     * ✅ ATUALIZADO: Emitir propinas para vários meses e para um aluno específico.
     */
    public function emitirMensalidades(Request $request, FinanceiroService $financeiro)
    {
        $dados = $request->validate([
            'turma_id' => ['required', 'integer', 'exists:turmas,id'],
            'matricula_id' => ['nullable', 'integer', 'exists:matriculas,id'],
            'meses' => ['required', 'array', 'min:1'], // ✅ Array de meses
            'meses.*' => ['integer', 'between:1,12'],
            'ano' => ['required', 'integer', 'between:2000,2100'],
            'valor' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999'],
            'data_vencimento' => ['required', 'date'],
        ]);

        $query = Matricula::where('turma_id', $dados['turma_id'])->where('estado', 'ativa');
        if (! empty($dados['matricula_id'])) {
            $query->whereKey($dados['matricula_id']);
        }
        $matriculas = $query->get();
        abort_if($matriculas->isEmpty(), 422, 'Não existem matrículas activas.');

        $valor = $financeiro->valor($financeiro->centimos($dados['valor']));
        $emitidas = 0;
        $ignoradas = 0;

        DB::transaction(function () use ($matriculas, $dados, $valor, &$emitidas, &$ignoradas) {
            foreach ($matriculas as $matricula) {
                // Loop para os vários meses
                foreach ($dados['meses'] as $mes) {
                    $existe = Mensalidade::where('matricula_id', $matricula->id)
                        ->where('tipo', 'propina')
                        ->where('mes', $mes)
                        ->where('ano', $dados['ano'])
                        ->exists();

                    if ($existe) {
                        $ignoradas++;
                        continue;
                    }

                    Mensalidade::create([
                        'matricula_id' => $matricula->id,
                        'mes' => $mes,
                        'ano' => $dados['ano'],
                        'tipo' => 'propina',
                        'origem' => 'financeiro',
                        'is_adiantamento' => false,
                        'descricao' => 'Propina ' . $this->nomeMes($mes) . ' ' . $dados['ano'],
                        'valor' => $valor,
                        'estado' => 'pendente',
                        'data_vencimento' => $dados['data_vencimento'],
                    ]);
                    $emitidas++;
                }
            }
        });

        $mensagem = "{$emitidas} cobrança(s) emitida(s).";
        if ($ignoradas > 0) {
            $mensagem .= " {$ignoradas} ignorada(s) (já existiam).";
        }

        return redirect()->route('financeiro.index', ['mes' => $dados['meses'][0], 'ano' => $dados['ano']])
            ->with('sucesso', $mensagem);
    }

    public function registarPagamento(Request $request, Mensalidade $mensalidade, FinanceiroService $financeiro)
    {
        $dados = $request->validate([
            'valor_pago' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999'],
            'data_pagamento' => ['required', 'date', 'before_or_equal:today'],
            'metodo' => ['required', Rule::in(self::METODOS_PAGAMENTO)],
            'referencia' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($mensalidade, $dados, $request, $financeiro) {
            $mensalidade = Mensalidade::whereKey($mensalidade->id)->lockForUpdate()->firstOrFail();
            abort_if($mensalidade->estado === 'isento', 422, 'Não é possível cobrar uma mensalidade isenta.');

            $totalPago = $mensalidade->pagamentos()->sum('valor_pago');
            $saldo = $financeiro->saldoCentimos($mensalidade->valor, $totalPago);
            $valorPago = $financeiro->centimos($dados['valor_pago']);
            abort_if($valorPago > $saldo, 422, 'O pagamento excede o saldo em dívida.');

            $mensalidade->pagamentos()->create([
                'valor_pago' => $financeiro->valor($valorPago),
                'data_pagamento' => $dados['data_pagamento'],
                'metodo' => $dados['metodo'],
                'referencia' => $dados['referencia'] ?? null,
                'registado_por' => $request->user()->id,
            ]);
            $novoSaldo = $saldo - $valorPago;
            $mensalidade->update([
                'estado' => $novoSaldo === 0
                    ? 'pago'
                    : ($mensalidade->data_vencimento->lt(today()) ? 'atrasado' : 'pendente'),
            ]);
        });

        if ($mensalidade->matricula_id) {
            return redirect()
                ->route('matriculas.show', $mensalidade->matricula_id)
                ->with('sucesso', 'Pagamento registado; o saldo foi atualizado.');
        }

        return redirect()
            ->route('financeiro.index', ['mes' => $mensalidade->mes, 'ano' => $mensalidade->ano])
            ->with('sucesso', 'Pagamento registado; o saldo foi atualizado.');
    }

    public function registarDespesa(Request $request)
    {
        $dados = $request->validate([
            'categoria' => ['required', Rule::in(array_keys(self::CATEGORIAS_DESPESA))],
            'descricao' => ['required', 'string', 'max:255'],
            'valor' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999'],
            'data_despesa' => ['required', 'date', 'before_or_equal:today'],
            'metodo' => ['required', Rule::in(self::METODOS_PAGAMENTO)],
            'referencia' => ['nullable', 'string', 'max:255'],
        ]);





        
        $dados['registado_por'] = $request->user()->id;
        Despesa::create($dados);

        $data = Carbon::parse($dados['data_despesa']);
        return redirect()->route('financeiro.index', ['mes' => $data->month, 'ano' => $data->year])
            ->with('sucesso', 'Despesa registada com sucesso.');
    }

    public function recibo(Pagamento $pagamento, FinanceiroService $financeiro)
    {
        $pagamento->load(['mensalidade.matricula.aluno', 'mensalidade.matricula.turma', 'registadoPor']);
        $totalPago = $pagamento->mensalidade->pagamentos()->sum('valor_pago');
        $saldo = $financeiro->saldoCentimos($pagamento->mensalidade->valor, $totalPago);

        return Pdf::loadView('financeiro.recibo', [
            'pagamento' => $pagamento,
            'saldoCentimos' => $saldo,
            'financeiro' => $financeiro,
        ])->setPaper('a5')->download("recibo-pagamento-{$pagamento->id}.pdf");
    }

    private function nomeMes(int $mes): string
    {
        return [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março',
            4 => 'Abril', 5 => 'Maio', 6 => 'Junho',
            7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro',
            10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ][$mes] ?? '';
    }
}