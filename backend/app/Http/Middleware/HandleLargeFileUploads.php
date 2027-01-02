<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleLargeFileUploads
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // upload_max_filesize and post_max_size cannot change at runtime; see docs/CONFIGURATION.md.
        if ($request->is('api/media/upload')) {
            ini_set('max_execution_time', '300');
            ini_set('memory_limit', '256M');
        }

        return $next($request);
    }
}
