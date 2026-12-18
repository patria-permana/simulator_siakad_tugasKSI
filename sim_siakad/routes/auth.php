<?php

use App\Http\Controllers\Auth\CareerLinkController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');

    Route::get('/login/otp', [LoginController::class, 'showOtpForm'])->name('otp.show');
    Route::post('/login/otp', [LoginController::class, 'verifyOtp'])->name('otp.verify');
    Route::post('/login/otp/resend', [LoginController::class, 'resendOtp'])->name('otp.resend');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'update'])->name('password.update');
});

Route::get('/careerlink', [CareerLinkController::class, 'index'])->name('careerlink.index');
