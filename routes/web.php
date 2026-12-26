<?php

use App\Http\Controllers\AlunoController;
use App\Http\Controllers\AlunoDocumentoController;
use App\Http\Controllers\AlertaController;
use App\Http\Controllers\AnoLectivoController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AvaliacaoContinuaController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\DisciplinaController;
use App\Http\Controllers\DocumentoEscolarController;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\FinanceiroControlesController;
use App\Http\Controllers\HorarioController;
use App\Http\Controllers\MatriculaController;
use App\Http\Controllers\NivelEnsinoController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\PautaController;
use App\Http\Controllers\ModeloDocumentoController;
use App\Http\Controllers\PresencaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SalaController;
use App\Http\Controllers\TurmaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ValorTaxaController;
use App\Http\Controllers\VerificacaoDocumentoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// Aberta a quem recebe um documento: é para aqui que o QR aponta.
Route::get('verificar/{codigo?}', VerificacaoDocumentoController::class)
    ->middleware('throttle:30,1')->name('documentos.verificar');

Route::get('/dashboard', function (\App\Services\FinanceiroService $financeiro) {
    $totalAlunos = \App\Models\Aluno::count();
    $totalTurmas = \App\Models\Turma::count();
    $totalDisciplinas = \App\Models\Disciplina::count();
    $totalAnosLectivos = \App\Models\AnoLectivo::count();

    $classes = \App\Models\Classe::orderBy('ordem')->get();
    $graficoLabels = [];
    $graficoData = [];

    foreach ($classes as $classe) {
        $count = \App\Models\Matricula::whereHas('turma', function ($query) use ($classe) {
            $query->where('classe_id', $classe->id);
        })->where('estado', 'ativa')->count();

        $graficoLabels[] = $classe->nome;
        $graficoData[] = $count;
    }

    $mensalidadesAbertas = $financeiro->dividasAbertas()
        ->withSum('pagamentos', 'valor_pago')
        ->get(['id', 'valor']);

    $totalMensalidadesValorPendenteCentimos = $mensalidadesAbertas->sum(function ($mensalidade) {
        $valorCentimos = (int) round((float) $mensalidade->valor * 100);
        $pagoCentimos = (int) round((float) ($mensalidade->pagamentos_sum_valor_pago ?? 0) * 100);
        return max(0, $valorCentimos - $pagoCentimos);
    });

    $valorTotalPagoCentimos = (int) round((float) \App\Models\Pagamento::sum('valor_pago') * 100);

    $totalGlobal = $valorTotalPagoCentimos + $totalMensalidadesValorPendenteCentimos;
    $percentagemPaga = $totalGlobal > 0 ? round(($valorTotalPagoCentimos / $totalGlobal) * 100) : 0;

    return view('dashboard', compact(
        'totalAlunos',
        'totalTurmas',
        'totalDisciplinas',
        'totalAnosLectivos',
        'graficoLabels',
        'graficoData',
        'valorTotalPagoCentimos',
        'totalMensalidadesValorPendenteCentimos',
        'percentagemPaga'
    ));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ========================================
    // ALUNOS + DOCUMENTOS ESCOLARES
    // → admin, direcao, secretaria
    // ========================================
    Route::middleware('perfil:admin,direcao,secretaria')->group(function () {
        Route::get('documentos-escolares', [DocumentoEscolarController::class, 'index'])
            ->name('documentos-escolares.index');
        Route::get('documentos-escolares/{matricula}/declaracao-notas', [DocumentoEscolarController::class, 'declaracaoNotas'])
            ->name('documentos-escolares.declaracao-notas');
        Route::get('documentos-escolares/{matricula}/declaracao-frequencia', [DocumentoEscolarController::class, 'declaracaoFrequencia'])
            ->name('documentos-escolares.declaracao-frequencia');
        Route::get('documentos-escolares/{matricula}/certificado', [DocumentoEscolarController::class, 'certificado'])
            ->name('documentos-escolares.certificado');
        Route::get('documentos-escolares/{matricula}/boletim', [DocumentoEscolarController::class, 'boletim'])
            ->name('documentos-escolares.boletim');
        Route::get('documentos-escolares/{matricula}/cartao', [DocumentoEscolarController::class, 'cartao'])
            ->name('documentos-escolares.cartao');
        Route::get('documentos-escolares/{matricula}/outro/{modelo}', [DocumentoEscolarController::class, 'outro'])
            ->name('documentos-escolares.outro');

        Route::post('alunos/renovar-lote', [AlunoController::class, 'renovarLote'])
            ->name('alunos.renovar-lote');

        Route::resource('alunos', AlunoController::class);
        Route::get('alunos/{aluno}/documentos', [AlunoDocumentoController::class, 'index'])
            ->name('alunos.documentos.index');
        Route::post('alunos/{aluno}/documentos', [AlunoDocumentoController::class, 'store'])
            ->name('alunos.documentos.store');
        Route::get('alunos/{aluno}/documentos/{documento}/download', [AlunoDocumentoController::class, 'download'])
            ->name('alunos.documentos.download');
        Route::delete('alunos/{aluno}/documentos/{documento}', [AlunoDocumentoController::class, 'destroy'])
            ->name('alunos.documentos.destroy');
    });

    // ========================================
    // NÍVEIS + CLASSES + CURSOS + DISCIPLINAS + ANOS LECTIVOS
    // → admin, direcao
    // ========================================
    Route::middleware('perfil:admin,direcao')->group(function () {

        Route::resource('niveis', NivelEnsinoController::class)->parameters([
            'niveis' => 'nivel',
        ])->except(['show']);

        Route::resource('classes', ClasseController::class)->parameters([
            'classes' => 'classe',
        ])->except(['show']);
        Route::resource('cursos', CursoController::class);
        Route::resource('disciplinas', DisciplinaController::class);
        Route::resource('ano_lectivos', AnoLectivoController::class)->except(['show']);
        Route::resource('salas', SalaController::class)->except(['show']);
        Route::patch('salas/{sala}/toggle', [SalaController::class, 'toggleAtivo'])
            ->name('salas.toggle');

        Route::patch('ano_lectivos/{ano_lectivo}/toggle', [AnoLectivoController::class, 'toggleAtivo'])
            ->name('ano_lectivos.toggle');

        Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');

        Route::get('valores', [ValorTaxaController::class, 'index'])->name('valores.index');
        Route::put('valores', [ValorTaxaController::class, 'update'])->name('valores.update');
    });

    // ========================================
    // TURMAS
    // ========================================
    Route::middleware('perfil:admin,direcao')->group(function () {
        Route::get('turmas/create', [TurmaController::class, 'create'])->name('turmas.create');
        Route::post('turmas', [TurmaController::class, 'store'])->name('turmas.store');
    });

    Route::middleware('perfil:admin,direcao,secretaria,professor')->group(function () {
        Route::get('turmas/{turma}/lista-alunos', [TurmaController::class, 'listaAlunos'])
            ->name('turmas.alunos.lista');
        Route::get('turmas/{turma}/lista-alunos/csv', [TurmaController::class, 'exportarListaAlunos'])
            ->name('turmas.alunos.csv');
        Route::get('turmas/{turma}/lista-alunos/excel', [TurmaController::class, 'exportarListaAlunosExcel'])
            ->name('turmas.alunos.excel');
        Route::get('turmas/{turma}/lista-alunos/word', [TurmaController::class, 'exportarListaAlunosWord'])
            ->name('turmas.alunos.word');
        Route::get('turmas/{turma}/lista-alunos/pdf', [TurmaController::class, 'exportarListaAlunosPdf'])
            ->name('turmas.alunos.pdf');
    });

    Route::middleware('perfil:admin,direcao')->group(function () {
        Route::get('turmas/{turma}/edit', [TurmaController::class, 'edit'])->name('turmas.edit');
        Route::put('turmas/{turma}', [TurmaController::class, 'update'])->name('turmas.update');
        Route::patch('turmas/{turma}', [TurmaController::class, 'update']);
        Route::delete('turmas/{turma}', [TurmaController::class, 'destroy'])->name('turmas.destroy');

        Route::get('turmas/{turma}/disciplinas', [TurmaController::class, 'gerirDisciplinas'])
            ->name('turmas.disciplinas');
        Route::post('turmas/{turma}/disciplinas', [TurmaController::class, 'guardarDisciplinas'])
            ->name('turmas.disciplinas.guardar');
    });

    Route::middleware('perfil:admin,direcao,secretaria,professor')->group(function () {
        Route::get('turmas', [TurmaController::class, 'index'])->name('turmas.index');
        Route::get('turmas/{turma}', [TurmaController::class, 'show'])->name('turmas.show');
    });

    Route::middleware('perfil:admin,direcao,secretaria,professor')->group(function () {
        Route::get('horarios', [HorarioController::class, 'index'])->name('horarios.index');
        Route::get('horarios/turmas/{turma}/disciplinas', [HorarioController::class, 'disciplinas'])
            ->name('horarios.disciplinas');
    });

    Route::middleware('perfil:admin,direcao')->group(function () {
        Route::post('horarios', [HorarioController::class, 'store'])->name('horarios.store');
        Route::delete('horarios/{horario}', [HorarioController::class, 'destroy'])->name('horarios.destroy');
    });

    // ========================================
    // NOTAS
    // ========================================
    Route::middleware('perfil:admin,direcao,professor')->group(function () {
        Route::get('notas', [NotaController::class, 'index'])->name('notas.index');
        Route::post('notas', [NotaController::class, 'store'])->name('notas.store');

        Route::get('notas/pdf', [NotaController::class, 'exportarPdf'])->name('notas.pdf');
        Route::get('presencas', [PresencaController::class, 'index'])->name('presencas.index');
        Route::post('presencas', [PresencaController::class, 'store'])->name('presencas.store');
        Route::get('presencas/relatorio', [PresencaController::class, 'relatorio'])->name('presencas.relatorio');
        Route::get('presencas/relatorio/csv', [PresencaController::class, 'exportarRelatorio'])->name('presencas.relatorio.csv');
    });

    Route::middleware('perfil:admin,direcao,professor')->group(function () {
        Route::get('avaliacoes', [AvaliacaoContinuaController::class, 'index'])
            ->name('avaliacoes.index');
        Route::post('avaliacoes', [AvaliacaoContinuaController::class, 'store'])
            ->name('avaliacoes.store');
        Route::delete('avaliacoes/{avaliacao}', [AvaliacaoContinuaController::class, 'destroy'])
            ->name('avaliacoes.destroy');
    });

    Route::middleware('perfil:admin,direcao')->patch('notas/{nota}/bloqueio', [NotaController::class, 'toggleBloqueio'])
        ->name('notas.bloqueio');

    Route::middleware('perfil:admin,direcao')->patch('notas/fechamento-pauta', [NotaController::class, 'toggleFechamento'])
        ->name('notas.pauta.fechamento');

    Route::middleware('perfil:admin,direcao,secretaria')->group(function () {
        Route::get('pautas', [PautaController::class, 'index'])->name('pautas.index');
        Route::get('pautas/pdf', [PautaController::class, 'pdf'])->name('pautas.pdf');
    });

    Route::middleware('perfil:admin,direcao')->group(function () {
        Route::get('pautas/resultado-anual', [PautaController::class, 'resultadoAnual'])
            ->name('pautas.resultado-anual');
        Route::post('pautas/resultado-anual/confirmar', [PautaController::class, 'confirmarResultadosAnuais'])
            ->name('pautas.resultado-anual.confirmar');
        Route::post('pautas/recurso', [PautaController::class, 'guardarRecurso'])
            ->name('pautas.recurso');
    });

    // ========================================
    // FINANCEIRO
    // ========================================
    Route::middleware('perfil:admin,direcao,secretaria')->prefix('financeiro')->name('financeiro.')->group(function () {
        Route::get('/', [FinanceiroController::class, 'index'])->name('index');

        // ✅ NOVO — Dashboard financeiro dedicado
        Route::get('/dashboard', [FinanceiroController::class, 'dashboard'])->name('dashboard');

        Route::get('/relatorios', [FinanceiroController::class, 'relatorios'])->name('relatorios');
        Route::get('/relatorios/csv', [FinanceiroController::class, 'exportarRelatorios'])->name('relatorios.csv');
        Route::get('/exportacao-contabil.csv', [FinanceiroControlesController::class, 'exportarContabilidade'])
            ->name('exportacao-contabil');
        Route::get('/conciliacao', [FinanceiroControlesController::class, 'conciliacao'])
            ->name('conciliacao');
        Route::patch('/pagamentos/{pagamento}/conciliacao', [FinanceiroControlesController::class, 'reconciliar'])
            ->name('pagamentos.conciliacao');
        Route::patch('/pagamentos/{pagamento}/desfazer-conciliacao', [FinanceiroControlesController::class, 'desfazerConciliacao'])
            ->name('pagamentos.conciliacao.desfazer');
        Route::post('/pagamentos/{pagamento}/estornos', [FinanceiroControlesController::class, 'estornar'])
            ->name('pagamentos.estornos.store');
        Route::get('/fecho-caixa', [FinanceiroControlesController::class, 'fechoCaixa'])
            ->name('fecho-caixa.index');
        Route::post('/fecho-caixa/abrir', [FinanceiroControlesController::class, 'abrirCaixa'])
            ->name('fecho-caixa.abrir');
        Route::get('/fecho-caixa/pdf', [FinanceiroControlesController::class, 'exportarFechoCaixaPdf'])
            ->name('fecho-caixa.pdf');
        Route::post('/fecho-caixa', [FinanceiroControlesController::class, 'fecharCaixa'])
            ->name('fecho-caixa.store');
        Route::patch('/fecho-caixa/{fecho}/reabrir', [FinanceiroControlesController::class, 'reabrirCaixa'])
            ->middleware('perfil:admin')
            ->name('fecho-caixa.reabrir');

        // ✅ NOVO — Totais por tipo de cobrança
        Route::get('/por-tipo', [FinanceiroController::class, 'porTipo'])->name('por-tipo');
        Route::get('/por-tipo/csv', [FinanceiroController::class, 'porTipoCsv'])->name('por-tipo.csv');

        Route::get('/alunos/{aluno}/extrato', [FinanceiroController::class, 'extratoAluno'])
            ->name('alunos.extrato');
        Route::get('/alunos/{aluno}/recibo-geral', [FinanceiroController::class, 'reciboGeralAluno'])
            ->name('alunos.recibo-geral');
        Route::post('/mensalidades', [FinanceiroController::class, 'emitirMensalidades'])->name('mensalidades.emitir');
        Route::post('/mensalidades/{mensalidade}/pagamentos', [FinanceiroController::class, 'registarPagamento'])
            ->name('pagamentos.store');

        // ✅ NOVO — Cancelar cobrança
        Route::patch('/mensalidades/{mensalidade}/cancelar', [FinanceiroController::class, 'cancelarCobranca'])
            ->name('mensalidades.cancelar');

        Route::post('/despesas', [FinanceiroController::class, 'registarDespesa'])->name('despesas.store');
        Route::get('/pagamentos/{pagamento}/recibo', [FinanceiroController::class, 'recibo'])->name('pagamentos.recibo');
    });

    Route::middleware('perfil:admin,direcao,secretaria')->group(function () {
        Route::get('alertas', [AlertaController::class, 'index'])->name('alertas.index');
        Route::patch('alertas/{alerta}/lido', [AlertaController::class, 'marcarComoLido'])
            ->name('alertas.lido');
    });

    // ========================================
    // MATRÍCULAS
    // ========================================
    Route::middleware('perfil:admin,direcao,secretaria')->group(function () {

        Route::get('matriculas/create/{aluno?}', [MatriculaController::class, 'create'])
            ->name('matriculas.create');

        Route::get('matriculas/renovacao-lote', [MatriculaController::class, 'renovacaoLoteForm'])
            ->name('matriculas.renovacao-lote');
        Route::post('matriculas/renovacao-lote', [MatriculaController::class, 'renovacaoLoteStore'])
            ->name('matriculas.renovacao-lote.store');

        Route::get('alunos/{aluno}/matriculas/renovar', [MatriculaController::class, 'createRenovacao'])
            ->name('matriculas.renovar.create');
        Route::post('alunos/{aluno}/matriculas/renovar', [MatriculaController::class, 'storeRenovacao'])
            ->name('matriculas.renovar.store');

        Route::get('matriculas/{matricula}/transferir', [MatriculaController::class, 'createTransferencia'])
            ->name('matriculas.transferir.create');
        Route::post('matriculas/{matricula}/transferir', [MatriculaController::class, 'transferir'])
            ->name('matriculas.transferir.store');

        Route::post('matriculas', [MatriculaController::class, 'store'])
            ->name('matriculas.store');

        Route::get('matriculas/{matricula}', [MatriculaController::class, 'show'])
            ->name('matriculas.show');

        Route::delete('matriculas/{matricula}', [MatriculaController::class, 'destroy'])
            ->name('matriculas.destroy');
    });

    // ========================================
    // UTILIZADORES → só admin
    // ========================================
    Route::middleware('perfil:admin')->group(function () {
        Route::resource('users', UserController::class);

        Route::patch('users/{user}/toggle', [UserController::class, 'toggleAtivo'])
            ->name('users.toggle');
    });

    Route::middleware('perfil:admin')->group(function () {
        Route::get('configuracoes', [App\Http\Controllers\ConfiguracaoController::class, 'edit'])->name('configuracoes.edit');
        Route::put('configuracoes', [App\Http\Controllers\ConfiguracaoController::class, 'update'])->name('configuracoes.update');

        // Modelos de documentos (cartão, certificado, declarações…)
        Route::controller(ModeloDocumentoController::class)->prefix('modelos-documentos')->name('modelos-documentos.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('criar', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('exemplo-word/{tipo}', 'exemploWord')->name('exemplo-word');
            Route::get('{modelo}/editar', 'edit')->name('edit');
            Route::put('{modelo}', 'update')->name('update');
            Route::delete('{modelo}', 'destroy')->name('destroy');
            Route::patch('{modelo}/estado', 'estado')->name('estado');
            Route::post('{modelo}/duplicar', 'duplicar')->name('duplicar');
            Route::match(['get', 'post'], '{modelo}/pre-visualizar', 'previa')->name('previa');
            Route::post('{modelo}/word', 'substituirWord')->name('word');
            Route::post('{modelo}/imagens', 'enviarImagem')->name('imagens.store');
            Route::get('{modelo}/imagens/{ficheiro}', 'verImagem')->name('imagens.show');
        });
    });

});

// ==========================================
// RENOVAÇÃO DE LICENÇA (credenciais no .env: LICENCA_EMAIL e LICENCA_CODIGO)
// ==========================================
Route::get('/renovar-licenca', function () {
    return view('auth.renovar');
})->name('renovar.form');

Route::post('/renovar-licenca', function (\Illuminate\Http\Request $request) {
    $email = (string) config('licenca.email');
    $codigo = (string) config('licenca.codigo');

    if ($email === '' || $codigo === ''
        || ! hash_equals($email, (string) $request->input('email'))
        || ! hash_equals($codigo, (string) $request->input('codigo'))) {
        return back()->withErrors(['codigo' => 'Email ou código secreto inválido.']);
    }

    $request->validate([
        'nova_data' => 'required|date|after:today',
    ]);

    $config = \App\Models\Configuracao::first() ?? new \App\Models\Configuracao();
    $config->data_expiracao = $request->nova_data;
    $config->save();

    return redirect()->route('login')->with('sucesso', 'Sistema renovado com sucesso até ' . \Carbon\Carbon::parse($request->nova_data)->format('d/m/Y'));
})->middleware('throttle:5,1')->name('renovar.store');

require __DIR__.'/auth.php';