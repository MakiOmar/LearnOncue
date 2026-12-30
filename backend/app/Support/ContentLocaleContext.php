<?php

namespace App\Support;

class ContentLocaleContext
{
    public const HEADER = 'X-Content-Locale';

    public function __construct(
        public readonly ?string $requested,
        public readonly string $resolved,
        public readonly bool $mismatched = false,
    ) {}

    public static function fromContainer(): self
    {
        if (app()->bound(self::class)) {
            return app(self::class);
        }

        $locale = ActiveSiteLocales::deploymentDefault();

        return new self(null, $locale);
    }
}