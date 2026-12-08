<?php

use App\Http\Middleware\Central\EnsureActivePlatformUser;
use App\Http\Middleware\Central\EnsureCentralSessionCookie;
use App\Http\Middleware\Central\RequireCentralReverification;
use App\Http\Middleware\Central\RequireDeveloperIdentity;
use App\Http\Middleware\Central\RequirePlatformCapability;
use App\Http\Middleware\Central\RequireSuperAdmin;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('central')
                ->prefix('platform')
                ->name('central.')
                ->group(base_path('routes/central.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group('central', [
            EnsureCentralSessionCookie::class,
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            ValidateCsrfToken::class,
            SubstituteBindings::class,
        ]);

        $middleware->alias([
            'central.active' => EnsureActivePlatformUser::class,
            'central.super_admin' => RequireSuperAdmin::class,
            'central.capability' => RequirePlatformCapability::class,
            'central.developer' => RequireDeveloperIdentity::class,
            'central.reverified' => RequireCentralReverification::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
