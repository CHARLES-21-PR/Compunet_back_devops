<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Registrar CartService como Singleton
        $this->app->singleton(\App\Services\CartService::class, function ($app) {
            return new \App\Services\CartService();
        });

        // Registrar el Facade Shop
        // Laravel resolverá automáticamente las dependencias del constructor de ShopManager
        $this->app->bind('shop', \App\Services\ShopManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
