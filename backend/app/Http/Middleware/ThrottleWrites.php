<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class ThrottleWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe() || $this->hasSpecificLimiter($request)) {
            return $next($request);
        }

        return app(ThrottleRequests::class)->handle($request, $next, 'writes');
    }

    private function hasSpecificLimiter(Request $request): bool
    {
        foreach ($request->route()?->gatherMiddleware() ?? [] as $middleware) {
            if (! is_string($middleware) || ! str_starts_with($middleware, 'throttle:')) {
                continue;
            }
            if ($middleware !== 'throttle:api') {
                return true;
            }
        }

        return false;
    }
}
