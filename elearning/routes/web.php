<?php

use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AssignmentSubmissionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\QuizAttemptController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuizQuestionController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
});

Route::get('/sso', [SsoController::class, 'consume'])->name('sso.consume');
Route::post('/logout', [LogoutController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'siakad.session'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/{jadwal}', [CourseController::class, 'show'])->whereNumber('jadwal')->name('courses.show');

    Route::post('/courses/{jadwal}/assignments', [AssignmentController::class, 'store'])
        ->whereNumber('jadwal')
        ->name('assignments.store');
    Route::get('/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::put('/assignments/{assignment}', [AssignmentController::class, 'update'])->name('assignments.update');
    Route::delete('/assignments/{assignment}', [AssignmentController::class, 'destroy'])->name('assignments.destroy');
    Route::get('/assignments/{assignment}/attachment', [AssignmentController::class, 'downloadAttachment'])
        ->name('assignments.attachment');
    Route::post('/assignments/{assignment}/submit', [AssignmentSubmissionController::class, 'store'])
        ->name('assignments.submit');
    Route::get('/submissions/{submission}/download', [AssignmentSubmissionController::class, 'download'])
        ->name('submissions.download');
    Route::post('/submissions/{submission}/grade', [AssignmentSubmissionController::class, 'grade'])
        ->name('submissions.grade');

    Route::post('/courses/{jadwal}/quizzes', [QuizController::class, 'store'])
        ->whereNumber('jadwal')
        ->name('quizzes.store');
    Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');
    Route::put('/quizzes/{quiz}', [QuizController::class, 'update'])->name('quizzes.update');
    Route::delete('/quizzes/{quiz}', [QuizController::class, 'destroy'])->name('quizzes.destroy');

    Route::post('/quizzes/{quiz}/questions', [QuizQuestionController::class, 'store'])->name('quiz-questions.store');
    Route::put('/quiz-questions/{question}', [QuizQuestionController::class, 'update'])->name('quiz-questions.update');
    Route::delete('/quiz-questions/{question}', [QuizQuestionController::class, 'destroy'])->name('quiz-questions.destroy');

    Route::post('/quizzes/{quiz}/start', [QuizAttemptController::class, 'start'])->name('quiz-attempts.start');
    Route::get('/quiz-attempts/{attempt}', [QuizAttemptController::class, 'show'])->name('quiz-attempts.show');
    Route::post('/quiz-attempts/{attempt}', [QuizAttemptController::class, 'submit'])->name('quiz-attempts.submit');
    Route::post('/quiz-attempts/{attempt}/answers/{answer}/grade', [QuizAttemptController::class, 'gradeEssay'])
        ->name('quiz-attempts.grade-answer');
    Route::post('/quiz-attempts/{attempt}/manual-grade', [QuizAttemptController::class, 'gradeManual'])
        ->name('quiz-attempts.manual-grade');
});
