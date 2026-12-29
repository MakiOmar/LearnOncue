<?php

namespace App\Support;

final class SitePageRegistry
{
    /**
     * @return array<string, string>
     */
    public static function paths(): array
    {
        return [
            'home' => '/',
            'courses' => '/courses',
            'teachers' => '/teachers',
            'about' => '/about',
            'contact' => '/contact',
            'privacy' => '/privacy',
            'terms' => '/terms',
            'faq' => '/faq',
            'help' => '/help',
            'login' => '/login',
            'register' => '/register',
        ];
    }

    public static function pathFor(?string $key): ?string
    {
        if ($key === null || $key === '') {
            return null;
        }

        return self::paths()[$key] ?? null;
    }

    /**
     * @return list<array{key: string, path: string}>
     */
    public static function options(): array
    {
        return collect(self::paths())
            ->map(fn (string $path, string $key) => ['key' => $key, 'path' => $path])
            ->values()
            ->all();
    }
}