<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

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
        // Register role middleware
        $this->app['router']->aliasMiddleware('role', \App\Http\Middleware\RoleMiddleware::class);

        // Define gates for authorization
        Gate::define('manage-tickets', function ($user) {
            return $user->isAgent() || $user->isAdmin();
        });

        Gate::define('manage-users', function ($user) {
            return $user->isAdmin();
        });

        Gate::define('manage-knowledge-base', function ($user) {
            return $user->isAgent() || $user->isAdmin();
        });

        Gate::define('access-helpline', function ($user) {
            return $user->isAgent() || $user->isAdmin();
        });
    }
}
