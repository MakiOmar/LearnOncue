<?php

namespace App\Support;

class ResolvedTranslation
{
    /**
     * @param  array<string, mixed>  $fields
     * @param  list<string>  $availableLocales
     */
    public function __construct(
        public readonly string $requestedLocale,
        public readonly ?string $resolvedLocale,
        public readonly bool $isFallback,
        public readonly bool $isMissing,
        public readonly array $fields,
        public readonly array $availableLocales,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'requested_locale' => $this->requestedLocale,
            'resolved_locale' => $this->resolvedLocale,
            'is_fallback' => $this->isFallback,
            'is_missing' => $this->isMissing,
            'available_locales' => $this->availableLocales,
            'fields' => $this->fields,
        ];
    }
}