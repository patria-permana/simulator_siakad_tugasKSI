<?php

use App\Http\Controllers\Api\AuthController as ApiAuthController;
use App\Http\Controllers\Api\CourseController as ApiCourseController;
use Illuminate\Support\Facades\Route;

Route::middleware('siakad.api')->group(function (): void {
    Route::get('/auth/me', [ApiAuthController::class, 'me'])->name('api.auth.me');
    Route::post('/auth/logout', [ApiAuthController::class, 'logout'])->name('api.auth.logout');

    Route::get('/courses', [ApiCourseController::class, 'index'])->name('api.courses.index');
    Route::get('/courses/{jadwal}', [ApiCourseController::class, 'show'])->name('api.courses.show');
});
