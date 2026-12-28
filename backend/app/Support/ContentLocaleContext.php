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
        return app(self::class);
    }
}