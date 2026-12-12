<?php

use Illuminate\Support\Facades\Route;

Route::prefix('manage/admin')
    ->name('manage.admin.')
    ->middleware(['auth', 'verified', 'role:admin'])
    ->group(function () {
        Route::view('/catalogue', 'backoffice.admin.catalogue')
            ->middleware('permission:manage-catalogue')
            ->name('catalogue');

        Route::view('/cms', 'backoffice.admin.cms')
            ->middleware('permission:manage-cms')
            ->name('cms');

        Route::view('/users', 'backoffice.admin.users')
            ->middleware('permission:manage-users-roles')
            ->name('users');
    });
