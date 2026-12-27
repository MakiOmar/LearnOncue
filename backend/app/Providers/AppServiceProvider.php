<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request) {
            $limit = max(1, (int) config('http-rate-limits.auth_per_minute', 5));
            $email = strtolower(substr((string) $request->input('email', ''), 0, 255));

            return Limit::perMinute($limit)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            $limit = max(1, (int) config('http-rate-limits.api_per_minute', 60));
            $key = $request->user()?->getAuthIdentifier()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute($limit)->by($key);
        });

        RateLimiter::for('public', function (Request $request) {
            $limit = max(1, (int) config('http-rate-limits.public_per_minute', 60));

            return Limit::perMinute($limit)->by('ip:'.$request->ip());
        });
    }
}
