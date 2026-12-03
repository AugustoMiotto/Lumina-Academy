<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CoauthorshipController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\OerMaterialController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas Públicas (Visitantes & Acervo de Materiais Abertos)
|--------------------------------------------------------------------------
*/
Route::get('/', [OerMaterialController::class, 'index'])->name('home');
Route::get('/materiais', [OerMaterialController::class, 'index'])->name('oer.index');
Route::get('/certificates/verify/{hashCode}', [CertificateController::class, 'show'])->name('certificates.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.authenticate');
});

/*
|--------------------------------------------------------------------------
| Rotas Autenticadas (auth)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    /*
    |----------------------------------------------------------------------
    | Perfil do Usuário (Visualização, Edição e Exclusão de Conta)
    |----------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |----------------------------------------------------------------------
    | Grupo de Mentores (role:mentor,admin)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:mentor,admin')
        ->prefix('mentor')
        ->name('mentor.')
        ->group(function (): void {
            Route::post('/credentials', [AuthController::class, 'submitMentorCredentials'])
                ->name('credentials.submit');

            // CRUD completo de Cursos e Mentorias + Finalização
            Route::get('/courses/create', [CourseController::class, 'create'])
                ->name('courses.create');
            Route::post('/courses', [CourseController::class, 'store'])
                ->name('courses.store');
            Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])
                ->whereNumber('course')
                ->name('courses.edit');
            Route::put('/courses/{course}', [CourseController::class, 'update'])
                ->whereNumber('course')
                ->name('courses.update');
            Route::post('/courses/{course}/finish', [CourseController::class, 'finish'])
                ->whereNumber('course')
                ->name('courses.finish');
            Route::delete('/courses/{course}', [CourseController::class, 'destroy'])
                ->whereNumber('course')
                ->name('courses.destroy');

            // CRUD completo de Materiais Abertos
            Route::get('/materiais/create', [OerMaterialController::class, 'create'])
                ->name('oer.create');
            Route::post('/materiais', [OerMaterialController::class, 'store'])
                ->name('oer.store');
            Route::get('/materiais/{oerMaterial}/edit', [OerMaterialController::class, 'edit'])
                ->whereNumber('oerMaterial')
                ->name('oer.edit');
            Route::put('/materiais/{oerMaterial}', [OerMaterialController::class, 'update'])
                ->whereNumber('oerMaterial')
                ->name('oer.update');
            Route::delete('/materiais/{oerMaterial}', [OerMaterialController::class, 'destroy'])
                ->whereNumber('oerMaterial')
                ->name('oer.destroy');

            // Coautoria de projeto
            Route::post('/courses/{course}/coauthorships', [CoauthorshipController::class, 'store'])
                ->whereNumber('course')
                ->name('courses.coauthorships.store');
            Route::delete('/coauthorships/{coauthorship}', [CoauthorshipController::class, 'destroy'])
                ->whereNumber('coauthorship')
                ->name('coauthorships.destroy');

            // Conclusão individual de matrícula pelo mentor
            Route::post('/enrollments/{enrollment}/complete', [EnrollmentController::class, 'complete'])
                ->whereNumber('enrollment')
                ->name('enrollments.complete');
        });

    /*
    |----------------------------------------------------------------------
    | Grupo Geral Autenticado (role:aprendiz,mentor,admin)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:aprendiz,mentor,admin')->group(function (): void {
        // Catálogo e detalhes de cursos
        Route::get('/courses', [CourseController::class, 'index'])
            ->name('courses.index');
        Route::get('/courses/{course}', [CourseController::class, 'show'])
            ->whereNumber('course')
            ->name('courses.show');

        // Inscrição, progresso do aluno e cancelamento
        Route::post('/courses/{course}/enroll', [EnrollmentController::class, 'store'])
            ->whereNumber('course')
            ->name('courses.enroll');
        Route::patch('/enrollments/{enrollment}/progress', [EnrollmentController::class, 'atualizarProgresso'])
            ->whereNumber('enrollment')
            ->name('enrollments.progress');
        Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])
            ->whereNumber('enrollment')
            ->name('enrollments.destroy');

        // Avaliações de curso
        Route::post('/courses/{course}/evaluations', [EvaluationController::class, 'store'])
            ->whereNumber('course')
            ->name('courses.evaluations.store');
        Route::delete('/evaluations/{evaluation}', [EvaluationController::class, 'destroy'])
            ->whereNumber('evaluation')
            ->name('evaluations.destroy');

        // Certificados (listagem, emissão online e download em PDF)
        Route::get('/certificates', [CertificateController::class, 'index'])
            ->name('certificates.index');
        Route::post('/courses/{course}/certificates', [CertificateController::class, 'store'])
            ->whereNumber('course')
            ->name('courses.certificates.store');
        Route::get('/courses/{course}/certificate/pdf', [CertificateController::class, 'downloadPdf'])
            ->whereNumber('course')
            ->name('courses.certificates.pdf');
    });

    /*
    |----------------------------------------------------------------------
    | Grupo Administrativo / Instituição (role:admin)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {
            Route::post('/mentors/{mentor}/verify', [AuthController::class, 'verifyMentorCredentials'])
                ->whereNumber('mentor')
                ->name('mentors.verify');
        });
});
