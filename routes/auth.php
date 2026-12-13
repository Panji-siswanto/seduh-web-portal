<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\PasswordController;
use Illuminate\Support\Facades\Route;

// Google OAuth Routes
Route::prefix('auth/google')->name('google.')->group(function () {
    Route::get('redirect', [GoogleController::class, 'redirect'])->name('redirect');
    Route::get('callback', [GoogleController::class, 'callback'])->name('callback');
    Route::get('confirm-link', [GoogleController::class, 'showConfirmLink'])->name('confirm-link');
    Route::post('confirm-link', [GoogleController::class, 'confirmLink'])->name('confirm-link.submit');
    Route::post('cancel-link', [GoogleController::class, 'cancelLink'])->name('cancel-link');
});

// Guest Authentication & Password Recovery Routes
Route::middleware('guest')->group(function () {
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);

    Route::get('forgot-password', [PasswordController::class, 'showForgotPassword'])->name('password.request');
    Route::post('forgot-password', [PasswordController::class, 'sendResetLink'])
        ->middleware('throttle:10,1')
        ->name('password.email');

    Route::get('reset-password/{token}', [PasswordController::class, 'showResetPassword'])->name('password.reset');
    Route::post('reset-password', [PasswordController::class, 'resetPassword'])
        ->middleware('throttle:10,1')
        ->name('password.store');
});

// Signed Email Verification Link (works across devices & browsers without requiring an active session)
Route::get('verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

// Authenticated Session, Verification & Password Security Routes
Route::middleware('auth')->group(function () {
    Route::get('verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [PasswordController::class, 'showConfirmPassword'])->name('password.confirm');
    Route::post('confirm-password', [PasswordController::class, 'confirmPassword']);
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
});
