<?php

use App\Http\Controllers\Central\CentralAuthController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [CentralAuthController::class, 'login'])->name('login');

Route::middleware(['auth:central', 'central.active'])->group(function (): void {
    Route::post('/logout', [CentralAuthController::class, 'logout'])->name('logout');
    Route::get('/me', [CentralAuthController::class, 'me'])->name('me');
});
