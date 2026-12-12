<?php

use App\Http\Controllers\Backoffice\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('manage/ops')
    ->name('manage.ops.')
    ->middleware(['auth', 'verified', 'role:admin|manager'])
    ->group(function () {
        Route::view('/inventory', 'backoffice.ops.inventory')
            ->middleware('permission:manage-inventory')
            ->name('inventory');

        Route::view('/restocks', 'backoffice.ops.restocks')
            ->middleware('permission:manage-suppliers-restocks')
            ->name('restocks');

        Route::view('/orders', 'backoffice.ops.orders')
            ->middleware('permission:manage-orders')
            ->name('orders');

        Route::view('/shipments', 'backoffice.ops.shipments')
            ->middleware('permission:manage-shipments')
            ->name('shipments');

        Route::view('/reports', 'backoffice.ops.reports')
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