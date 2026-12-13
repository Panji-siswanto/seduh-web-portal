<?php

namespace App\Providers;

use App\Contracts\ShippingRateProvider;
use App\Services\ShippingRateCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ShippingRateProvider::class, ShippingRateCalculator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
