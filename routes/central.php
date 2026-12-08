<?php

use App\Http\Controllers\Central\CentralAuthController;
use App\Http\Controllers\Central\CentralAuthorizationController;
use App\Http\Controllers\Central\CentralRecoveryController;
use App\Http\Controllers\Central\CentralReverificationController;
use App\Http\Controllers\Central\CentralWebAuthnController;
use App\Models\Central\PlatformUser;
use Illuminate\Support\Facades\Route;

Route::post('/login', [CentralAuthController::class, 'login'])->name('login');
Route::post('/webauthn/login/options', [CentralWebAuthnController::class, 'authenticationOptions'])
    ->name('webauthn.login.options');
Route::post('/webauthn/login/verify', [CentralWebAuthnController::class, 'verifyAuthentication'])
    ->name('webauthn.login.verify');
Route::post('/recovery/recover', [CentralRecoveryController::class, 'recover'])
    ->name('recovery.recover');

Route::middleware(['auth:central', 'central.active'])->group(function (): void {
    Route::post('/logout', [CentralAuthController::class, 'logout'])->name('logout');
    Route::get('/me', [CentralAuthController::class, 'me'])->name('me');

    Route::middleware(['central.super_admin'])->group(function (): void {
        Route::get('/super-admin/status', [CentralAuthorizationController::class, 'superAdminStatus'])
            ->name('super-admin.status');

        Route::post('/reverify/options', [CentralReverificationController::class, 'webauthnOptions'])
            ->name('reverify.options');
        Route::post('/reverify/verify', [CentralReverificationController::class, 'webauthnVerify'])
            ->name('reverify.verify');
        Route::post('/reverify/password', [CentralReverificationController::class, 'passwordVerify'])
            ->name('reverify.password');

        Route::get('/webauthn/credentials', [CentralWebAuthnController::class, 'listCredentials'])
            ->name('webauthn.credentials.index');
        Route::post('/webauthn/register/options', [CentralWebAuthnController::class, 'registrationOptions'])
            ->name('webauthn.register.options');
        Route::post('/webauthn/register/verify', [CentralWebAuthnController::class, 'verifyRegistration'])
            ->name('webauthn.register.verify');

        Route::middleware(['central.reverified'])->group(function (): void {
            Route::delete('/webauthn/credentials/{credentialId}', [CentralWebAuthnController::class, 'revokeCredential'])
                ->name('webauthn.credentials.revoke');
            Route::post('/recovery/codes/issue', [CentralRecoveryController::class, 'issueCodes'])
                ->name('recovery.codes.issue');
        });

        Route::middleware([
            'central.capability:'.PlatformUser::CAPABILITY_DEVELOPER_CONSOLE,
            'central.developer',
        ])->group(function (): void {
            Route::get('/developer/capability-check', [CentralAuthorizationController::class, 'developerCapabilityCheck'])
                ->name('developer.capability-check');
        });
    });
});
