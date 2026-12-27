<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetValidationLocale
{
    public const SUPPORTED = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        // Only validation messages follow the header; content accessors keep the app locale.
        $header = (string) $request->header('Accept-Language', '');
        $locale = strtolower(substr(trim(explode(',', $header)[0]), 0, 2));

        app()->instance('validation.locale', in_array($locale, self::SUPPORTED, true) ? $locale : '');

        return $next($request);
    }

    public static function locale(): ?string
    {
        return app()->bound('validation.locale') ? (app('validation.locale') ?: null) : null;
    }

    public static function message(string $key, array $replace = []): string
    {
        return __('messages.'.$key, $replace, self::locale() ?? app()->getLocale());
    }
}
