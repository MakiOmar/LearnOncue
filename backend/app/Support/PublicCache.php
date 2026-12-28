<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class PublicCache
{
    public const VERSION_KEY = 'public:version';

    public static function version(): int
    {
        Cache::add(self::VERSION_KEY, 1);

        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public static function bump(): void
    {
        Cache::add(self::VERSION_KEY, 1);
        Cache::increment(self::VERSION_KEY);
    }
}
