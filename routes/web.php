<?php

use App\Http\Controllers\Backoffice\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\PolicyController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/locale', LocaleController::class)->name('locale.switch');

Route::get('/track', fn () => view('track', ['orderNumber' => null]))
    ->middleware('throttle:60,1')
    ->name('track.index');
Route::get('/track/{orderNumber}', fn (string $orderNumber) => view('track', ['orderNumber' => $orderNumber]))
    ->middleware('throttle:60,1')
    ->name('track.show');

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('webhooks.midtrans');

Route::get('/terms', [PolicyController::class, 'terms'])->name('policy.terms');
Route::get('/privacy', [PolicyController::class, 'privacy'])->name('policy.privacy');
Route::get('/refund-policy', [PolicyController::class, 'refund'])->name('policy.refund');

Route::middleware(['auth', 'verified', 'role:admin|manager'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/manage', [DashboardController::class, 'index'])->name('manage.dashboard');
});

require __DIR__.'/customer.php';
require __DIR__.'/admin.php';
require __DIR__.'/manager.php';
require __DIR__.'/auth.php';

// Ensure unmatched URLs pass through the web middleware stack (session + SetLocale cookie) before rendering errors.404.
Route::fallback(fn () => abort(404));
