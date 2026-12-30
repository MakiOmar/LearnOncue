<?php

namespace App\Http\Middleware;

use App\Support\ContentLocaleContext;
use App\Support\PublicCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ApplyPublicCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $cacheable = $this->cacheable($request);
        $key = $cacheable ? $this->key($request) : null;

        if ($key !== null) {
            $cached = Cache::get($key);
            if (is_array($cached) && isset($cached['body'], $cached['status'])) {
                $response = response($cached['body'], $cached['status']);
                $response->headers->set('Content-Type', $cached['content_type'] ?? 'application/json');
                $this->applyHeaders($request, $response, true);

                return $response;
            }
        }

        $response = $next($request);
        $this->applyHeaders($request, $response, $this->shareable($request));

        if ($key !== null && $response->getStatusCode() === 200) {
            Cache::put($key, [
                'body' => $response->getContent(),
                'status' => 200,
                'content_type' => $response->headers->get('Content-Type'),
            ], max(1, (int) config('http-cache.s_maxage', 60)));
        }

        return $response;
    }

    private function cacheable(Request $request): bool
    {
        return $this->shareable($request);
    }

    private function shareable(Request $request): bool
    {
        if (! $request->isMethod('GET') || ! $this->allowlisted($request)) {
            return false;
        }

        $context = app()->bound(ContentLocaleContext::class) ? app(ContentLocaleContext::class) : null;
        if ($context?->mismatched) {
            return false;
        }

        if (! $this->urlLocaleMatchesResolved($request, $context)) {
            return false;
        }

        if (! $this->queryAllowed($request)) {
            return false;
        }

        return $request->user('sanctum') === null;
    }

    private function urlLocaleMatchesResolved(Request $request, ?ContentLocaleContext $context): bool
    {
        $queryLocale = $this->normalizeLocale($request->query('locale'));
        if ($queryLocale === null || $context === null) {
            return false;
        }

        return $queryLocale === $context->resolved;
    }

    private function normalizeLocale(mixed $value): ?string
    {
        $locale = strtolower(substr(trim((string) $value), 0, 5));

        return $locale === '' ? null : $locale;
    }

    private function allowlisted(Request $request): bool
    {
        $path = trim($request->path(), '/');
        if (in_array($path, config('http-cache.public_gets', []), true)) {
            return true;
        }

        return (bool) preg_match('#^api/languages/[a-z]{2,5}$#', $path);
    }

    private function queryAllowed(Request $request): bool
    {
        $allowed = config('http-cache.query_keys', []);
        foreach (array_keys($request->query()) as $key) {
            if (! in_array($key, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    private function key(Request $request): string
    {
        $query = $request->query();
        ksort($query);
        $locale = app(ContentLocaleContext::class)->resolved;

        return 'public:'.$request->path().':'.$locale.':v'.PublicCache::version().':'.sha1(json_encode($query));
    }

    private function applyHeaders(Request $request, Response $response, bool $shareable): void
    {
        if ($shareable && $response->getStatusCode() === 200) {
            $sMaxAge = max(1, (int) config('http-cache.s_maxage', 60));
            $stale = max(0, (int) config('http-cache.stale_while_revalidate', 30));
            $response->headers->set('Cache-Control', "public, s-maxage={$sMaxAge}, stale-while-revalidate={$stale}");
            $response->headers->set('Vary', 'X-Content-Locale');

            return;
        }

        $response->headers->set('Cache-Control', 'private, no-store');
    }
}
