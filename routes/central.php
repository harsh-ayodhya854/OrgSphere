<?php

use App\Http\Controllers\Central\CentralAuthController;
use App\Http\Controllers\Central\CentralAuthorizationController;
use App\Models\Central\PlatformUser;
use Illuminate\Support\Facades\Route;

Route::post('/login', [CentralAuthController::class, 'login'])->name('login');

Route::middleware(['auth:central', 'central.active'])->group(function (): void {
    Route::post('/logout', [CentralAuthController::class, 'logout'])->name('logout');
    Route::get('/me', [CentralAuthController::class, 'me'])->name('me');

    Route::middleware(['central.super_admin'])->group(function (): void {
        Route::get('/super-admin/status', [CentralAuthorizationController::class, 'superAdminStatus'])
            ->name('super-admin.status');

        Route::middleware([
            'central.capability:'.PlatformUser::CAPABILITY_DEVELOPER_CONSOLE,
            'central.developer',
        ])->group(function (): void {
            Route::get('/developer/capability-check', [CentralAuthorizationController::class, 'developerCapabilityCheck'])
                ->name('developer.capability-check');
        });
    });
});
