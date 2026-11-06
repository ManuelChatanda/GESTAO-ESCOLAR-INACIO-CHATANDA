<?php

namespace App\Http\Controllers;

use App\Models\Despesa;
use App\Models\Aluno;
use App\Models\Configuracao;
use App\Models\Matricula;
use App\Models\Mensalidade;
use App\Models\Pagamento;
use App\Models\Turma;
use App\Services\FinanceiroService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'pesquisa' => ['nullable', 'string', 'max:150'],
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
            'estado_divida' => ['nullable', 'string', 'in:abertas,vencidas,por_vencer'],
        ]);

        $mes = (int) ($filtros['mes'] ?? now()->month);
        $ano = (int) ($filtros['ano'] ?? now()->year);
        $tipoFiltro = $filtros['tipo'] ?? null;
        $pesquisa = trim($filtros['pesquisa'] ?? '');
        $turmaId = $filtros['turma_id'] ?? null;
        $estadoDivida = $filtros['estado_divida'] ?? 'abertas';
        $filtrarAlunoETurma = function ($query) use ($pesquisa, $turmaId) {
            $query
                ->when($pesquisa !== '', fn ($q) => $q->whereHas('matricula.aluno', fn ($aluno) => $aluno
                    ->where('nome_completo', 'like', "%{$pesquisa}%")
                    ->orWhere('numero_matricula', 'like', "%{$pesquisa}%")
                    ->orWhere('numero_bi', 'like', "%{$pesquisa}%")))
                ->when($turmaId, fn ($q) => $q->whereHas('matricula', fn ($matricula) => $matricula->where('turma_id', $turmaId)));
        };
        $filtrarPagamentoAlunoETurma = function ($query) use ($pesquisa, $turmaId) {
            $query
                ->when($pesquisa !== '', fn ($q) => $q->whereHas('mensalidade.matricula.aluno', fn ($aluno) => $aluno
                    ->where('nome_completo', 'like', "%{$pesquisa}%")
                    ->orWhere('numero_matricula', 'like', "%{$pesquisa}%")
                    ->orWhere('numero_bi', 'like', "%{$pesquisa}%")))
                ->when($turmaId, fn ($q) => $q->whereHas('mensalidade.matricula', fn ($matricula) => $matricula->where('turma_id', $turmaId)));
        };
        $filtrarEstadoDivida = function ($query) use ($estadoDivida) {
            $query->when($estadoDivida === 'vencidas', fn ($q) => $q->whereDate('data_vencimento', '<', today()))
                ->when($estadoDivida === 'por_vencer', fn ($q) => $q->whereDate('data_vencimento', '>=', today()));
        };

        $inicio = sprintf('%04d-%02d-01', $ano, $mes);
        $fim = Carbon::parse($inicio)->endOfMonth()->toDateString();

        // Total recebido (respeitando o filtro)
        $totalRecebidoCentimos = $financeiro->centimos(
            Pagamento::whereBetween('data_pagamento', [$inicio, $fim])
                ->when($tipoFiltro === 'propina', fn($q) => $q->whereHas('mensalidade', fn($m) => $m->where('tipo', 'propina')))
                ->when($tipoFiltro === 'taxa', fn($q) => $q->whereHas('mensalidade', fn($m) => $m->where('tipo', '!=', 'propina')))
                ->where($filtrarPagamentoAlunoETurma)
                ->sum('valor_pago')
        );

        $totalDespesasCentimos = $financeiro->centimos(
            Despesa::whereBetween('data_despesa', [$inicio, $fim])->sum('valor')
        );

        // Dívidas em aberto (respeitando o filtro)
        $abertas = $financeiro->dividasAbertas()
            ->when($tipoFiltro === 'propina', fn($q) => $q->where('tipo', 'propina'))
            ->when($tipoFiltro === 'taxa', fn($q) => $q->where('tipo', '!=', 'propina'))
            ->where($filtrarAlunoETurma)
            ->where($filtrarEstadoDivida)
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
            ->where($filtrarAlunoETurma)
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
            ->where($filtrarAlunoETurma)
            ->where($filtrarEstadoDivida)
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
                ->when($tipoFiltro === 'propina', fn($q) => $q->whereHas('mensalidade', fn($m) => $m->where('tipo', 'propina')))
                ->when($tipoFiltro === 'taxa', fn($q) => $q->whereHas('mensalidade', fn($m) => $m->where('tipo', '!=', 'propina')))
                ->where($filtrarPagamentoAlunoETurma)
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

    public function relatorios(Request $request, FinanceiroService $financeiro)
    {
        $dados = $this->dadosRelatorio($request, $financeiro);
        $dados['turmas'] = Turma::with('classe')->orderBy('nome')->get();
        $dados['anosLectivos'] = \App\Models\AnoLectivo::orderByDesc('data_inicio')->get();

        return view('financeiro.relatorios', $dados);
    }

    public function exportarRelatorios(Request $request, FinanceiroService $financeiro): StreamedResponse
    {
        $dados = $this->dadosRelatorio($request, $financeiro);
        $inicio = $dados['filtros']['data_inicio'];
        $fim = $dados['filtros']['data_fim'];

        return response()->streamDownload(function () use ($dados, $financeiro) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, ['RELATÓRIO FINANCEIRO'], ';');
            fputcsv($saida, ['Período', $dados['filtros']['data_inicio'], $dados['filtros']['data_fim']], ';');
            fputcsv($saida, ['Cobrado (Kz)', $financeiro->valor($dados['totalCobradoCentimos'])], ';');
            fputcsv($saida, ['Recebido (Kz)', $financeiro->valor($dados['totalRecebidoCentimos'])], ';');
            fputcsv($saida, ['Despesas (Kz)', $financeiro->valor($dados['totalDespesasCentimos'])], ';');
            fputcsv($saida, ['Saldo em aberto (Kz)', $financeiro->valor($dados['saldoEmAbertoCentimos'])], ';');
            fputcsv($saida, []);
            fputcsv($saida, ['COBRANÇAS', 'Aluno', 'Turma', 'Tipo', 'Vencimento', 'Cobrado (Kz)', 'Pago (Kz)', 'Em dívida (Kz)'], ';');

            foreach ($dados['mensalidades'] as $mensalidade) {
                fputcsv($saida, [
                    'Cobrança',
                    $mensalidade->matricula?->aluno?->nome_completo ?? '',
                    $mensalidade->matricula?->turma?->nome ?? '',
                    $mensalidade->tipo,
                    $mensalidade->data_vencimento?->format('Y-m-d'),
                    $financeiro->valor($financeiro->centimos($mensalidade->valor)),
                    $financeiro->valor($financeiro->centimos($mensalidade->pagamentos_sum_valor_pago ?? 0)),
                    $financeiro->valor($mensalidade->saldo_centimos),
                ], ';');
            }

            fputcsv($saida, []);
            fputcsv($saida, ['RECEBIMENTOS', 'Data', 'Aluno', 'Turma', 'Tipo de cobrança', 'Método', 'Valor (Kz)'], ';');
            $dados['pagamentos']->each(function (Pagamento $pagamento) use ($saida, $financeiro) {
                fputcsv($saida, [
                    'Recebimento',
                    $pagamento->data_pagamento?->format('Y-m-d'),
                    $pagamento->mensalidade?->matricula?->aluno?->nome_completo ?? '',
                    $pagamento->mensalidade?->matricula?->turma?->nome ?? '',
                    $pagamento->mensalidade?->tipo ?? '',
                    $pagamento->metodo,
                    $financeiro->valor($financeiro->centimos($pagamento->valor_pago)),
                ], ';');
            });

            fputcsv($saida, []);
            fputcsv($saida, ['DESPESAS', 'Data', 'Categoria', 'Descrição', 'Método', 'Valor (Kz)'], ';');
            foreach ($dados['despesas'] as $despesa) {
                fputcsv($saida, [
                    'Despesa',
                    $despesa->data_despesa?->format('Y-m-d'),
                    self::CATEGORIAS_DESPESA[$despesa->categoria] ?? $despesa->categoria,
                    $despesa->descricao,
                    $despesa->metodo,
                    $financeiro->valor($financeiro->centimos($despesa->valor)),
                ], ';');
            }

            fclose($saida);
        }, "relatorio-financeiro-{$inicio}-{$fim}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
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
        $escola = Configuracao::first();
        $logoPath = $escola?->logo && Storage::disk('public')->exists($escola->logo)
            ? Storage::disk('public')->path($escola->logo)
            : public_path('template/assets/images/tuni.png');
        $logoExtension = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        $logoMime = match ($logoExtension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            default => 'image/png',
        };
        $logoBase64 = 'data:'.$logoMime.';base64,'.base64_encode(file_get_contents($logoPath));

        return Pdf::loadView('financeiro.recibo', [
            'pagamento' => $pagamento,
            'saldoCentimos' => $saldo,
            'financeiro' => $financeiro,
            'escola' => $escola,
            'logoBase64' => $logoBase64,
        ])->setPaper('a5')->download("recibo-pagamento-{$pagamento->id}.pdf");
    }

    public function reciboGeralAluno(Request $request, Aluno $aluno, FinanceiroService $financeiro)
    {
        $dados = $request->validate([
            'ano_lectivo_id' => ['required', 'integer', 'exists:ano_lectivos,id'],
        ]);

        $matriculas = $aluno->matriculas()
            ->with(['anoLectivo', 'turma.classe'])
            ->where('ano_lectivo_id', $dados['ano_lectivo_id'])
            ->get();
        abort_if($matriculas->isEmpty(), 404);

        $pagamentos = Pagamento::with('mensalidade.matricula.turma')
            ->whereHas('mensalidade', fn ($query) => $query->whereIn('matricula_id', $matriculas->pluck('id')))
            ->orderBy('data_pagamento')
            ->orderBy('id')
            ->get();

        $escola = Configuracao::first();
        $totalPagoCentimos = $pagamentos->sum(
            fn (Pagamento $pagamento) => $financeiro->centimos($pagamento->valor_pago)
        );
        return Pdf::loadView('financeiro.recibo-geral', [
            'aluno' => $aluno,
            'matricula' => $matriculas->first(),
            'anoLectivo' => $matriculas->first()->anoLectivo,
            'pagamentos' => $pagamentos,
            'totalPagoCentimos' => $totalPagoCentimos,
            'financeiro' => $financeiro,
            'escola' => $escola,
        ])->setPaper('a4')->download("recibo-geral-{$aluno->numero_matricula}-{$dados['ano_lectivo_id']}.pdf");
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

    private function dadosRelatorio(Request $request, FinanceiroService $financeiro): array
    {
        $filtros = $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'turma_id' => ['nullable', 'integer', 'exists:turmas,id'],
            'ano_lectivo_id' => ['nullable', 'integer', 'exists:ano_lectivos,id'],
            'tipo' => ['nullable', 'string', 'in:propina,taxa'],
        ]);
        $filtros['data_inicio'] = $filtros['data_inicio'] ?? now()->startOfMonth()->toDateString();
        $filtros['data_fim'] = $filtros['data_fim'] ?? today()->toDateString();

        $aplicarFiltrosMatricula = function ($query) use ($filtros) {
            $query->when(isset($filtros['turma_id']), fn ($matricula) => $matricula->where('turma_id', $filtros['turma_id']))
                ->when(isset($filtros['ano_lectivo_id']), fn ($matricula) => $matricula->where('ano_lectivo_id', $filtros['ano_lectivo_id']));
        };
        $mensalidadesQuery = Mensalidade::query()
            ->whereBetween('data_vencimento', [$filtros['data_inicio'], $filtros['data_fim']])
            ->where('estado', '!=', 'isento')
            ->when($filtros['tipo'] ?? null, fn ($query, $tipo) => $query->where('tipo', $tipo === 'taxa' ? '!=' : '=', 'propina'))
            ->whereHas('matricula', $aplicarFiltrosMatricula);

        $mensalidades = (clone $mensalidadesQuery)
            ->with(['matricula.aluno', 'matricula.turma'])
            ->withSum('pagamentos', 'valor_pago')
            ->orderBy('data_vencimento')
            ->get();
        foreach ($mensalidades as $mensalidade) {
            $mensalidade->saldo_centimos = $financeiro->saldoCentimos(
                $mensalidade->valor,
                $mensalidade->pagamentos_sum_valor_pago ?? 0
            );
        }

        $pagamentosQuery = Pagamento::query()
            ->whereBetween('data_pagamento', [$filtros['data_inicio'], $filtros['data_fim']])
            ->whereHas('mensalidade', function ($mensalidade) use ($filtros, $aplicarFiltrosMatricula) {
                $mensalidade->when($filtros['tipo'] ?? null, fn ($query, $tipo) => $query->where('tipo', $tipo === 'taxa' ? '!=' : '=', 'propina'))
                    ->whereHas('matricula', $aplicarFiltrosMatricula);
            });

        $pagamentos = (clone $pagamentosQuery)
            ->with(['mensalidade.matricula.aluno', 'mensalidade.matricula.turma'])
            ->orderBy('data_pagamento')
            ->orderBy('id')
            ->get();
        $despesas = Despesa::whereBetween('data_despesa', [$filtros['data_inicio'], $filtros['data_fim']])
            ->orderBy('data_despesa')
            ->orderBy('id')
            ->get();

        $totalCobradoCentimos = $mensalidades->sum(fn (Mensalidade $mensalidade) => $financeiro->centimos($mensalidade->valor));
        $saldoEmAbertoCentimos = $mensalidades->sum(fn (Mensalidade $mensalidade) => $mensalidade->saldo_centimos);

        return [
            'filtros' => $filtros,
            'mensalidades' => $mensalidades,
            'pagamentos' => $pagamentos,
            'despesas' => $despesas,
            'totalCobradoCentimos' => $totalCobradoCentimos,
            'saldoEmAbertoCentimos' => $saldoEmAbertoCentimos,
            'totalRecebidoCentimos' => $pagamentos->sum(fn (Pagamento $pagamento) => $financeiro->centimos($pagamento->valor_pago)),
            'totalDespesasCentimos' => $despesas->sum(fn (Despesa $despesa) => $financeiro->centimos($despesa->valor)),
            'despesasPorCategoria' => $despesas->groupBy('categoria'),
            'financeiro' => $financeiro,
        ];
    }
}