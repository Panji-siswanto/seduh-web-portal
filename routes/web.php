<?php

use App\Http\Controllers\Backoffice\DashboardController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware(['auth', 'verified', 'role:admin|manager'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/manage', [DashboardController::class, 'index'])->name('manage.dashboard');
});

require __DIR__.'/customer.php';
require __DIR__.'/admin.php';
require __DIR__.'/manager.php';
require __DIR__.'/auth.php';