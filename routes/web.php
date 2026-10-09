<?php

use App\Http\Controllers\AlunoController;
use App\Http\Controllers\AnoLectivoController;
use App\Http\Controllers\ClasseController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\DisciplinaController;
use App\Http\Controllers\MatriculaController;
use App\Http\Controllers\NivelEnsinoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TurmaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    $totalAlunos = \App\Models\Aluno::count();
    $totalTurmas = \App\Models\Turma::count();
    $totalDisciplinas = \App\Models\Disciplina::count();
    $totalCursos = \App\Models\Curso::count();
    $totalAnosLectivos = \App\Models\AnoLectivo::count();
    $totalNiveisEnsino = \App\Models\NivelEnsino::count();
    $totalClasses = \App\Models\Classe::count();
    $totalUtilizadores = \App\Models\User::count();
    $totalMensalidades = \App\Models\Mensalidade::where('estado', 'pendente')->count();

    return view('dashboard', compact(
        'totalAlunos',
        'totalTurmas',
        'totalDisciplinas',
        'totalCursos',
        'totalAnosLectivos',
        'totalNiveisEnsino',
        'totalClasses',
        'totalUtilizadores',
        'totalMensalidades'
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
        Route::resource('alunos', AlunoController::class);
    });

    // ========================================
    // NÍVEIS + CLASSES + CURSOS + DISCIPLINAS + ANOS LECTIVOS
    // → admin, direcao
    // ========================================
    Route::middleware('perfil:admin,direcao')->group(function () {
        Route::resource('niveis', NivelEnsinoController::class);
        Route::resource('classes', ClasseController::class);
        Route::resource('cursos', CursoController::class);
        Route::resource('disciplinas', DisciplinaController::class);
        Route::resource('ano_lectivos', AnoLectivoController::class);

        Route::patch('ano_lectivos/{ano_lectivo}/toggle', [AnoLectivoController::class, 'toggleAtivo'])
            ->name('ano_lectivos.toggle');
    });

    // ========================================
    // TURMAS → todos os perfis
    // ========================================
    Route::middleware('perfil:admin,direcao,secretaria,professor')->group(function () {
        Route::resource('turmas', TurmaController::class);
    });

    // ========================================
    // GERIR DISCIPLINAS DA TURMA → admin, direcao
    // ========================================
    Route::middleware('perfil:admin,direcao')->group(function () {
        Route::get('turmas/{turma}/disciplinas', [TurmaController::class, 'gerirDisciplinas'])
            ->name('turmas.disciplinas');

        Route::post('turmas/{turma}/disciplinas', [TurmaController::class, 'guardarDisciplinas'])
            ->name('turmas.disciplinas.guardar');
    });

    // ========================================
    // MATRÍCULAS → admin, direcao, secretaria
    // ========================================
    Route::middleware('perfil:admin,direcao,secretaria')->group(function () {
        Route::get('matriculas/create/{aluno?}', [MatriculaController::class, 'create'])
            ->name('matriculas.create');

        Route::post('matriculas', [MatriculaController::class, 'store'])
            ->name('matriculas.store');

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

});

require __DIR__.'/auth.php';