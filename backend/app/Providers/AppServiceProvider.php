<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\Video\GumletClientInterface::class, \App\Services\Video\GumletClient::class);
        $this->app->bind(\App\Contracts\PaymentGateway::class, \App\Services\Payments\FawryPayAtFawryGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function ($request) {
            return Limit::perMinute((int) config('http-rate-limits.api_per_minute', 120))
                ->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('checkout', function ($request) {
            return Limit::perMinute((int) config('http-rate-limits.checkout_per_minute', 10))
                ->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('payment-refresh', function ($request) {
            return Limit::perMinute((int) config('http-rate-limits.payment_refresh_per_minute', 20))
                ->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('fawry-webhook', function ($request) {
            return Limit::perMinute((int) config('http-rate-limits.fawry_webhook_per_minute', 120))
                ->by($request->ip());
        });
        RateLimiter::for('login', function ($request) {
            return Limit::perMinute((int) config('http-rate-limits.login_per_minute', 10))
                ->by(strtolower((string) $request->input('email')).'|'.$request->ip());
        });
        RateLimiter::for('playback-start', function ($request) {
            return Limit::perMinute((int) config('http-rate-limits.playback_start_per_minute', 30))
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
