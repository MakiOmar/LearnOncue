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
        // Increase PHP limits for file uploads
        if ($request->is('api/media/upload')) {
            // Log current limits for debugging
            \Log::info('Media upload - Current PHP limits:', [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'max_execution_time' => ini_get('max_execution_time'),
                'memory_limit' => ini_get('memory_limit')
            ]);

            // Try to set higher limits for media uploads
            $uploadMaxSize = ini_set('upload_max_filesize', '100M');
            $postMaxSize = ini_set('post_max_size', '100M');
            $executionTime = ini_set('max_execution_time', 300); // 5 minutes
            $inputTime = ini_set('max_input_time', 300);
            $memoryLimit = ini_set('memory_limit', '256M');

            // Log if settings were applied
            \Log::info('Media upload - Settings applied:', [
                'upload_max_filesize_set' => $uploadMaxSize !== false,
                'post_max_size_set' => $postMaxSize !== false,
                'max_execution_time_set' => $executionTime !== false,
                'new_upload_max_filesize' => ini_get('upload_max_filesize'),
                'new_post_max_size' => ini_get('post_max_size')
            ]);

            // If we can't set the limits, return a helpful error
            if ($uploadMaxSize === false || $postMaxSize === false) {
                \Log::warning('Could not set PHP upload limits. File upload may fail for large files.');
            }
        }

        return $next($request);
    }
}