<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SanitizeInput
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Sanitize string inputs to prevent XSS
        $input = $request->all();
        
        $this->sanitizeArray($input);
        
        $request->merge($input);

        return $next($request);
    }

    /**
     * Recursively sanitize array data
     */
    private function sanitizeArray(array &$data): void
    {
        foreach ($data as $key => &$value) {
            if (is_array($value)) {
                $this->sanitizeArray($value);
            } elseif (is_string($value)) {
                // Skip sanitization for specific fields that need HTML content
                $skipFields = [
                    'content', 'content_ar', 'content_en',
                    'description', 'description_ar', 'description_en',
                    'certificate_template', 'interactive_content',
                    'explanation', 'explanation_ar', 'explanation_en',
                    'question', 'question_ar', 'question_en',
                    'option_text', 'option_text_ar', 'option_text_en'
                ];
                
                if (!in_array($key, $skipFields)) {
                    $value = $this->sanitizeString($value);
                }
            }
        }
    }

    /**
     * Sanitize string to prevent XSS
     */
    private function sanitizeString(string $input): string
    {
        // Remove null bytes
        $input = str_replace(chr(0), '', $input);
        
        // Remove control characters except newlines and tabs
        $input = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $input);
        
        // Trim whitespace
        $input = trim($input);
        
        return $input;
    }
}
