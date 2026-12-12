<?php

use App\Http\Controllers\Backoffice\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('manage/ops')
    ->name('manage.ops.')
    ->middleware(['auth', 'verified', 'role:admin|manager'])
    ->group(function () {
        Route::get('/inventory', [DashboardController::class, 'section'])
            ->defaults('section', 'inventory')
            ->middleware('permission:manage-inventory')
            ->name('inventory');

        Route::get('/restocks', [DashboardController::class, 'section'])
            ->defaults('section', 'restocks')
            ->middleware('permission:manage-suppliers-restocks')
            ->name('restocks');

        Route::get('/orders', [DashboardController::class, 'section'])
            ->defaults('section', 'orders')
            ->middleware('permission:manage-orders')
            ->name('orders');

        Route::get('/shipments', [DashboardController::class, 'section'])
            ->defaults('section', 'shipments')
            ->middleware('permission:manage-shipments')
            ->name('shipments');

        Route::get('/reports', [DashboardController::class, 'section'])
            ->defaults('section', 'reports')
            ->middleware('permission:view-sales-reports')
            ->name('reports');

        Route::get('/vouchers', [DashboardController::class, 'section'])
            ->defaults('section', 'vouchers')
            ->middleware('permission:manage-vouchers')
            ->name('vouchers');

        Route::get('/inbox', [DashboardController::class, 'section'])
            ->defaults('section', 'inbox')
            ->middleware('permission:manage-contact-inbox')
            ->name('inbox');

        Route::get('/reviews', [DashboardController::class, 'section'])
            ->defaults('section', 'reviews')
            ->middleware('permission:moderate-reviews')
            ->name('reviews');
    });
