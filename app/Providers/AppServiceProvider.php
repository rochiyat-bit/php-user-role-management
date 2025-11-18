<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;

/**
 * App Service Provider
 *
 * Registers application services and bootstraps observers and other components.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Registers model observers and other application bootstrapping logic.
     *
     * @return void
     */
    public function boot(): void
    {
        // Register User model observer
        User::observe(UserObserver::class);
    }
}
