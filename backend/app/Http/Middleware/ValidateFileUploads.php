<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateFileUploads
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasFile('files')) {
            $files = $request->file('files');
            
            if (!is_array($files)) {
                $files = [$files];
            }

            foreach ($files as $file) {
                if (!$this->isValidFile($file)) {
                    return response()->json([
                        'success' => false,
                        'message' => api_message('invalid_file_type_or_size_only_images_and_documents_are_allowed')
                    ], 422);
                }
            }
        }

        return $next($request);
    }

    /**
     * Validate file type and size
     */
    private function isValidFile($file): bool
    {
        if (!$file || !$file->isValid()) {
            return false;
        }

        // Check file size (max 10MB)
        if ($file->getSize() > 10 * 1024 * 1024) {
            return false;
        }

        // Allowed MIME types
        $allowedMimes = [
            // Images
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/svg+xml',
            
            // Documents
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            
            // Text
            'text/plain',
            'text/csv',
            
            // Audio
            'audio/mpeg',
            'audio/wav',
            'audio/ogg',
            'audio/mp4',
            
            // Video
            'video/mp4',
            'video/avi',
            'video/mov',
            'video/wmv',
            'video/webm',
        ];

        $extension = strtolower((string) $file->getClientOriginalExtension());
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'mp3', 'wav', 'ogg', 'mp4', 'webm', 'mov'];

        return in_array($extension, $allowedExtensions, true)
            && in_array($file->getMimeType(), $allowedMimes, true);
    }
}
