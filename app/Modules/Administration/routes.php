<?php

use App\Modules\Administration\Controllers\SystemStatusController;
use App\Modules\Administration\Controllers\TenantController;
use App\Modules\Administration\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
|  Modul: Administration (nur Admin)
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'auth', 'admin'])->group(function () {
    Route::resource('tenants', TenantController::class)
        ->parameters(['tenants' => 'tenant']);

    Route::resource('users', UserController::class)
        ->except(['show'])
        ->parameters(['users' => 'user']);

    Route::get('systemstatus', [SystemStatusController::class, 'index'])->name('system.status');
});
