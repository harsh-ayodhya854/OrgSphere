<?php

namespace App\Providers;

use App\Models\Central\PlatformUser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('central-super-admin', static function ($user): bool {
            return $user instanceof PlatformUser && $user->isSuperAdmin();
        });

        Gate::define('central-capability', static function ($user, string $capability): bool {
            return $user instanceof PlatformUser && $user->hasCapability($capability);
        });

        Gate::define('central-developer', static function ($user): bool {
            return $user instanceof PlatformUser && $user->isDeveloper();
        });
    }
}
