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
        $header = trim((string) $request->header(ContentLocaleContext::HEADER, ''));
        $requested = $header !== '' ? strtolower(substr($header, 0, 5)) : null;

        if ($requested !== null && ! ActiveSiteLocales::isActive($requested)) {
            return response()->json([
                'success' => false,
                'message' => 'Unsupported content locale',
                'errors' => [
                    'content_locale' => ['The selected content locale is not active.'],
                ],
            ], 422);
        }

        $resolved = $requested ?? ActiveSiteLocales::deploymentDefault();

        app()->instance(ContentLocaleContext::class, new ContentLocaleContext($requested, $resolved));

        return $next($request);
    }
}