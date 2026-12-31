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
                $field => [api_message('custom_link_url_required')],
            ]);
        }

        if ($url === '#') {
            throw ValidationException::withMessages([
                $field => [api_message('bare_hash_link_not_allowed')],
            ]);
        }

        if (str_starts_with($url, '//')) {
            throw ValidationException::withMessages([
                $field => [api_message('scheme_relative_urls_not_allowed')],
            ]);
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) === 1) {
            $lower = strtolower($url);
            if (str_starts_with($lower, 'javascript:')) {
                throw ValidationException::withMessages([
                    $field => [api_message('javascript_links_not_allowed')],
                ]);
            }
            if (! str_starts_with($lower, 'http://') && ! str_starts_with($lower, 'https://')) {
                throw ValidationException::withMessages([
                    $field => [api_message('only_http_https_urls')],
                ]);
            }

            return $url;
        }

        if (! str_starts_with($url, '/')) {
            throw ValidationException::withMessages([
                $field => [api_message('site_paths_must_start_with_slash')],
            ]);
        }

        return $url;
    }
}