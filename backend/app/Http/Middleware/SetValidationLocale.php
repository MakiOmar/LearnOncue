<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetValidationLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // Only validation and API messages follow the header; content accessors keep the app locale.
        $header = (string) $request->header('Accept-Language', '');
        $locale = strtolower(substr(trim(explode(',', $header)[0]), 0, 2));

        app()->instance('validation.locale', in_array($locale, self::supported(), true) ? $locale : '');

        return $next($request);
    }

    /**
     * @return list<string>
     */
    public static function supported(): array
    {
        static $codes = null;
        if (is_array($codes)) {
            return $codes;
        }

        $codes = [];
        foreach (glob(lang_path('*'), GLOB_ONLYDIR) ?: [] as $directory) {
            $code = strtolower(basename($directory));
            if (preg_match('/^[a-z]{2}$/', $code) && is_file($directory.DIRECTORY_SEPARATOR.'messages.php')) {
                $codes[] = $code;
            }
        }

        return $codes !== [] ? $codes : ['ar', 'en'];
    }

    public static function locale(): ?string
    {
        if (app()->bound('validation.locale')) {
            return app('validation.locale') ?: null;
        }

        if (! app()->bound('request')) {
            return null;
        }

        $header = (string) request()->header('Accept-Language', '');
        $locale = strtolower(substr(trim(explode(',', $header)[0]), 0, 2));

        return in_array($locale, self::supported(), true) ? $locale : null;
    }

    public static function message(string $key, array $replace = []): string
    {
        $locale = self::locale() ?? app()->getLocale();
        $translated = __('messages.'.$key, $replace, $locale);

        return $translated === 'messages.'.$key
            ? __('messages.'.$key, $replace, app()->getFallbackLocale())
            : $translated;
    }
}
