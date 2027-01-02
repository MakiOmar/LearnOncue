<?php

namespace App\Providers;

use App\Http\Middleware\SetValidationLocale;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator as ValidationValidator;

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
        ResetPassword::createUrlUsing(fn ($notifiable, string $token) => config('app.dashboard_url').'/reset-password?'.http_build_query([
            'token' => $token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]));

        Validator::resolver(function ($translator, $data, $rules, $messages, $attributes) {
            $locale = SetValidationLocale::locale();
            if ($locale && $locale !== $translator->getLocale()) {
                $translator = clone $translator;
                $translator->setLocale($locale);
            }

            return new ValidationValidator($translator, $data, $rules, $messages, $attributes);
        });

        foreach ([
            \App\Models\Course::class,
            \App\Models\Lesson::class,
            \App\Models\Quiz::class,
            \App\Models\Subject::class,
            \App\Models\EducationalStage::class,
            \App\Models\EducationalPath::class,
            \App\Models\Level::class,
            \App\Models\SchoolType::class,
            \App\Models\User::class,
            \App\Models\Currency::class,
            \App\Models\CurrencyTranslation::class,
            \App\Models\CurrencySetting::class,
            \App\Models\ExchangeRate::class,
            \App\Models\SiteLanguage::class,
            \App\Models\Menu::class,
            \App\Models\MenuItem::class,
            \App\Models\MenuItemTranslation::class,
            \App\Models\LayoutVariant::class,
            \App\Models\LayoutVariantTranslation::class,
            \App\Models\HomepageSection::class,
            \App\Models\HomepageSectionTranslation::class,
            \App\Models\HomepageItem::class,
            \App\Models\HomepageItemTranslation::class,
        ] as $model) {
            $model::saved(fn () => \App\Support\PublicCache::bump());
            $model::deleted(fn () => \App\Support\PublicCache::bump());
        }

        $trusted = (string) config('trusted-proxies.at', '');
        if ($trusted === '*') {
            \Illuminate\Http\Middleware\TrustProxies::at('*');
        } else {
            $proxies = array_values(array_filter(array_map('trim', explode(',', $trusted))));
            if ($proxies !== []) {
                \Illuminate\Http\Middleware\TrustProxies::at($proxies);
            }
        }

        RateLimiter::for('auth', function (Request $request) {
            $limit = max(1, (int) config('http-rate-limits.auth_per_minute', 5));
            $email = $request->input('email', '');
            $email = is_string($email) ? strtolower(substr(trim($email), 0, 255)) : '';

            $limits = [
                Limit::perMinute($limit)->by($email.'|'.$request->ip()),
                Limit::perMinute(max($limit * 4, 20))->by('auth-ip:'.$request->ip()),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinute(max(1, (int) config('http-rate-limits.auth_email_per_minute', 10)))
                    ->by('auth-email:'.$email);
            }

            return $limits;
        });

        RateLimiter::for('writes', function (Request $request) {
            $limit = max(1, (int) config('http-rate-limits.writes_per_minute', 30));
            $key = $request->user()?->getAuthIdentifier()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute($limit)->by($key);
        });

        RateLimiter::for('uploads', function (Request $request) {
            $limit = max(1, (int) config('http-rate-limits.uploads_per_minute', 10));
            $key = $request->user()?->getAuthIdentifier()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute($limit)->by($key);
        });

        RateLimiter::for('bulk', function (Request $request) {
            $limit = max(1, (int) config('http-rate-limits.bulk_per_minute', 10));
            $key = $request->user()?->getAuthIdentifier()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return Limit::perMinute($limit)->by($key);
        });

        RateLimiter::for('api', function (Request $request) {
            if (! $request->isMethodSafe()) {
                return Limit::none();
            }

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

        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute((int) config('http-rate-limits.checkout_per_minute', 10))
                ->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('payment-refresh', function (Request $request) {
            return Limit::perMinute((int) config('http-rate-limits.payment_refresh_per_minute', 20))
                ->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('fawry-webhook', function (Request $request) {
            return Limit::perMinute((int) config('http-rate-limits.fawry_webhook_per_minute', 120))
                ->by($request->ip());
        });
        RateLimiter::for('playback-start', function (Request $request) {
            return Limit::perMinute((int) config('http-rate-limits.playback_start_per_minute', 30))
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
