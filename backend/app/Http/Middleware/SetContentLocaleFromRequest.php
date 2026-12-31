<?php

namespace App\Http\Middleware;

use App\Support\ActiveSiteLocales;
use App\Support\ContentLocaleContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetContentLocaleFromRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $queryLocale = $this->normalize($request->query('locale'));
        $headerLocale = $this->normalize($request->header(ContentLocaleContext::HEADER));
        $requested = $queryLocale ?? $headerLocale;

        if ($requested !== null && ! ActiveSiteLocales::isActive($requested)) {
            return response()->json([
                'success' => false,
                'message' => api_message('unsupported_content_locale'),
                'errors' => [
                    'content_locale' => [api_message('the_selected_content_locale_is_not_active')],
                ],
            ], 422);
        }

        $resolved = $requested ?? ActiveSiteLocales::deploymentDefault();
        $mismatched = $queryLocale !== null && $headerLocale !== null && $queryLocale !== $headerLocale;

        app()->instance(ContentLocaleContext::class, new ContentLocaleContext($requested, $resolved, $mismatched));

        return $next($request);
    }

    private function normalize(mixed $value): ?string
    {
        $locale = strtolower(substr(trim((string) $value), 0, 5));

        return $locale === '' ? null : $locale;
    }
}