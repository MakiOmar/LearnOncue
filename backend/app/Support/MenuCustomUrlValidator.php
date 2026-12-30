<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class MenuCustomUrlValidator
{
    public static function validate(?string $url, string $field = 'custom_url'): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            throw ValidationException::withMessages([
                $field => ['A custom link URL is required.'],
            ]);
        }

        if ($url === '#') {
            throw ValidationException::withMessages([
                $field => ['A bare # link is not allowed.'],
            ]);
        }

        if (str_starts_with($url, '//')) {
            throw ValidationException::withMessages([
                $field => ['Scheme-relative URLs are not allowed.'],
            ]);
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) === 1) {
            $lower = strtolower($url);
            if (str_starts_with($lower, 'javascript:')) {
                throw ValidationException::withMessages([
                    $field => ['javascript: links are not allowed.'],
                ]);
            }
            if (! str_starts_with($lower, 'http://') && ! str_starts_with($lower, 'https://')) {
                throw ValidationException::withMessages([
                    $field => ['Only http and https absolute URLs are allowed.'],
                ]);
            }

            return $url;
        }

        if (! str_starts_with($url, '/')) {
            throw ValidationException::withMessages([
                $field => ['Site paths must start with /.'],
            ]);
        }

        return $url;
    }
}