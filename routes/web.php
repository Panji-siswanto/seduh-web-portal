<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('/catalogue', 'catalogue')->name('catalogue');
    Route::view('/shop', 'catalogue')->name('shop');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::view('/dashboard', 'dashboard')
    ->middleware(['auth', 'verified', 'role:admin|manager'])
    ->name('dashboard');

require __DIR__.'/auth.php';
