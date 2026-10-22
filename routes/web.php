<?php

use App\Http\Controllers\AlunoController;
use App\Http\Controllers\AnoLectivoController;
use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\DisciplinaController;
use App\Http\Controllers\FinanceiroController;
use App\Http\Controllers\MatriculaController;
use App\Http\Controllers\NivelEnsinoController;
use App\Http\Controllers\NotaController;
use App\Http\Controllers\PautaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SalaController;
use App\Http\Controllers\TurmaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ValorTaxaController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

Route::get('/dashboard', function (\App\Services\FinanceiroService $financeiro) {
    $totalAlunos = \App\Models\Aluno::count();
    $totalTurmas = \App\Models\Turma::count();
    $totalDisciplinas = \App\Models\Disciplina::count();
    $totalCursos = \App\Models\Curso::count();
    $totalAnosLectivos = \App\Models\AnoLectivo::count();
    $totalNiveisEnsino = \App\Models\NivelEnsino::count();
    $totalClasses = \App\Models\Classe::count();
    $totalUtilizadores = \App\Models\User::count();
    $mensalidadesAbertas = $financeiro->dividasAbertas()
        ->withSum('pagamentos', 'valor_pago')
        ->with(['matricula.aluno', 'matricula.turma'])
        ->orderBy('data_vencimento')
        ->get(['id', 'matricula_id', 'valor', 'data_vencimento']);
    $mensalidadesComSaldo = $mensalidadesAbertas->filter(function ($mensalidade) {
        $valorCentimos = (int) round((float) $mensalidade->valor * 100);
        $pagoCentimos = (int) round((float) ($mensalidade->pagamentos_sum_valor_pago ?? 0) * 100);

        return $valorCentimos > $pagoCentimos;
    });
    $totalMensalidades = $mensalidadesComSaldo->count();
    $totalMensalidadesValorPendenteCentimos = $mensalidadesComSaldo->sum(function ($mensalidade) {
        $valorCentimos = (int) round((float) $mensalidade->valor * 100);
        $pagoCentimos = (int) round((float) ($mensalidade->pagamentos_sum_valor_pago ?? 0) * 100);

        return max(0, $valorCentimos - $pagoCentimos);
    });
    $totalMensalidadesAtrasadas = $mensalidadesComSaldo
        ->filter(fn ($mensalidade) => $mensalidade->data_vencimento->lt(today()))
        ->count();
    $mensalidadesVencidasAlerta = $mensalidadesComSaldo
        ->filter(fn ($mensalidade) => $mensalidade->data_vencimento->lt(today()))
        ->take(5)
        ->map(function ($mensalidade) {
            $mensalidade->saldo_pendente_centimos = max(
                0,
                (int) round((float) $mensalidade->valor * 100)
                    - (int) round((float) ($mensalidade->pagamentos_sum_valor_pago ?? 0) * 100)
            );

            return $mensalidade;
        });

    return view('dashboard', compact(
        'totalAlunos',
        'totalTurmas',
        'totalDisciplinas',
        'totalCursos',
        'totalAnosLectivos',
        'totalNiveisEnsino',
        'totalClasses',
        'totalUtilizadores',
        'totalMensalidades',
        'totalMensalidadesValorPendenteCentimos',
        'totalMensalidadesAtrasadas',
        'mensalidadesVencidasAlerta'
    ));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {

    // Perfil do utilizador (Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ========================================
    // ALUNOS → admin, direcao, secretaria
    // ========================================
    Route::middleware('perfil:admin,direcao,secretaria')->group(function () {
        Route::post('alunos/renovar-lote', [AlunoController::class, 'renovarLote'])
            ->name('alunos.renovar-lote');

        Route::resource('alunos', AlunoController::class);
    });

    // ========================================
    // NÍVEIS + CLASSES + CURSOS + DISCIPLINAS + ANOS LECTIVOS
    // → admin, direcao
    // ========================================
    Route::middleware('perfil:admin,direcao')->group(function () {

        Route::resource('niveis', NivelEnsinoController::class)->parameters([
            'niveis' => 'nivel',
        ]);

        Route::resource('classes', ClasseController::class)->parameters([
            'classes' => 'classe',
        ]);
        Route::resource('cursos', CursoController::class);
        Route::resource('disciplinas', DisciplinaController::class);
        Route::resource('ano_lectivos', AnoLectivoController::class);
        Route::resource('salas', SalaController::class)->except(['show']);
        Route::patch('salas/{sala}/toggle', [SalaController::class, 'toggleAtivo'])
            ->name('salas.toggle');

        Route::patch('ano_lectivos/{ano_lectivo}/toggle', [AnoLectivoController::class, 'toggleAtivo'])
            ->name('ano_lectivos.toggle');

        Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');

        // ========================================
        // 💰 CONFIGURAR VALORES DAS TAXAS
        // ========================================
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

    // ========================================
    // NOTAS
    // ========================================
    Route::middleware('perfil:admin,direcao,professor')->group(function () {
        Route::get('notas', [NotaController::class, 'index'])->name('notas.index');
        Route::post('notas', [NotaController::class, 'store'])->name('notas.store');
        
        // ✅ NOVO: Rota para gerar o PDF da Mini-Pauta
        Route::get('notas/pdf', [NotaController::class, 'exportarPdf'])->name('notas.pdf');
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
        Route::patch('pautas/matriculas/{matricula}/resultado-anual', [PautaController::class, 'guardarResultadoAnual'])
            ->name('pautas.resultado-anual.guardar');
    });

    // ========================================
    // FINANCEIRO
    // ========================================
    Route::middleware('perfil:admin,direcao,secretaria')->prefix('financeiro')->name('financeiro.')->group(function () {
        Route::get('/', [FinanceiroController::class, 'index'])->name('index');
        Route::get('/alunos/{aluno}/extrato', [FinanceiroController::class, 'extratoAluno'])
            ->name('alunos.extrato');
        Route::post('/mensalidades', [FinanceiroController::class, 'emitirMensalidades'])->name('mensalidades.emitir');
        Route::post('/mensalidades/{mensalidade}/pagamentos', [FinanceiroController::class, 'registarPagamento'])
            ->name('pagamentos.store');
        Route::post('/despesas', [FinanceiroController::class, 'registarDespesa'])->name('despesas.store');
        Route::get('/pagamentos/{pagamento}/recibo', [FinanceiroController::class, 'recibo'])->name('pagamentos.recibo');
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

    Route::get('configuracoes', [App\Http\Controllers\ConfiguracaoController::class, 'edit'])->name('configuracoes.edit');
Route::put('configuracoes', [App\Http\Controllers\ConfiguracaoController::class, 'update'])->name('configuracoes.update');

});

// ==========================================
// ROTA SECRETA DE RENOVAÇÃO DE LICENÇA
// ==========================================
Route::get('/renovar-licenca', function () {
    return view('auth.renovar');
})->name('renovar.form');

Route::post('/renovar-licenca', function (\Illuminate\Http\Request $request) {
    // ⚠️ O TEU EMAIL E CÓDIGO SECRETO AQUI (ALTERA ESTES DADOS)
    $emailSecreto = 'dono@tandasoft.com'; 
    $codigoSecreto = 'TC-MASTER-2026'; 

    // 1. Validar as credenciais secretas
    if ($request->email !== $emailSecreto || $request->codigo !== $codigoSecreto) {
        return back()->withErrors(['codigo' => 'Email ou código secreto inválido.']);
    }

    // 2. Validar a nova data
    $request->validate([
        'nova_data' => 'required|date|after:today',
    ]);

    // 3. Atualizar a base de dados com a data escolhida
    $config = \App\Models\Configuracao::first();
    $config->data_expiracao = $request->nova_data;
    $config->save();
    
    return redirect()->route('login')->with('sucesso', 'Sistema renovado com sucesso até ' . \Carbon\Carbon::parse($request->nova_data)->format('d/m/Y'));
})->name('renovar.store');

require __DIR__.'/auth.php';

