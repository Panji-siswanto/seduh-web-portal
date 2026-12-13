<?php

namespace App\Providers;

use App\Contracts\ShippingRateProvider;
use App\Mail\Transport\BrevoApiTransport;
use App\Services\ShippingRateCalculator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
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
        if (
            (bool) config('app.force_https', false)
            || ($this->app->environment('production') && str_starts_with((string) config('app.url', ''), 'https://'))
        ) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', fn (array $config = []): BrevoApiTransport => new BrevoApiTransport(
            apiKey: (string) ($config['key'] ?? config('services.brevo.key') ?? ''),
            endpoint: (string) ($config['endpoint'] ?? config('services.brevo.endpoint', 'https://api.brevo.com/v3/smtp/email')),
        ));
    }
}
