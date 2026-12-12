<?php

use App\Http\Controllers\Backoffice\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('manage/admin')
    ->name('manage.admin.')
    ->middleware(['auth', 'verified', 'role:admin'])
    ->group(function () {
        Route::view('/catalogue', 'backoffice.admin.catalogue')
            ->middleware('permission:manage-catalogue')
            ->name('catalogue');

        Route::get('/cms', [DashboardController::class, 'section'])
            ->defaults('section', 'cms')
            ->middleware('permission:manage-cms')
            ->name('cms');

        Route::get('/users', [DashboardController::class, 'section'])
            ->defaults('section', 'users')
            ->middleware('permission:manage-users-roles')
            ->name('users');
    });