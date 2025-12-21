<?php

namespace Gsingh722\UserDiscounts;

use Illuminate\Support\ServiceProvider;

class UserDiscountServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/user-discounts.php' => config_path('user-discounts.php'),
        ], 'config');

        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/user-discounts.php',
            'user-discounts'
        );

        $this->app->singleton(Services\DiscountService::class, function ($app) {
            return new Services\DiscountService();
        });
    }
}
