<?php

namespace App\Services;

use App\Support\ResolvedTranslation;
use App\Support\TranslationCompleteness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class TranslationResolver
{
    /**
     * @param  Collection<int, Model>  $translations  Loaded translation rows for one entity.
     * @param  list<string>  $translatableAttributes  Attribute names to expose in fields (whole row; no mixing).
     */
    public function resolve(
        Collection $translations,
        string $entityType,
        string $requestedLocale,
        ?string $fallbackLocale,
        array $translatableAttributes,
        bool $forPublic = true,
        bool $adminExactLocale = false,
    ): ResolvedTranslation {
        $requestedLocale = strtolower($requestedLocale);
        $fallbackLocale = $fallbackLocale !== null ? strtolower($fallbackLocale) : null;

        $indexed = $translations->keyBy(fn (Model $row) => strtolower((string) $row->getAttribute('locale')));

        $availableLocales = $this->availableLocales($indexed, $entityType, $forPublic && ! $adminExactLocale);

        if ($adminExactLocale) {
            $row = $indexed->get($requestedLocale);

            return new ResolvedTranslation(
                requestedLocale: $requestedLocale,
                resolvedLocale: $row ? $requestedLocale : null,
                isFallback: false,
                isMissing: $row === null,
                fields: $row ? $this->fieldsFromRow($row, $translatableAttributes) : [],
                availableLocales: $availableLocales,
            );
        }

        $candidates = array_values(array_unique(array_filter([
            $requestedLocale,
            $fallbackLocale,
        ])));

        foreach ($candidates as $locale) {
            $row = $indexed->get($locale);
            if (! $row instanceof Model) {
                continue;
            }
            if ($forPublic && ! TranslationCompleteness::isComplete($row, $entityType)) {
                continue;
            }

            return new ResolvedTranslation(
                requestedLocale: $requestedLocale,
                resolvedLocale: $locale,
                isFallback: $locale !== $requestedLocale,
                isMissing: false,
                fields: $this->fieldsFromRow($row, $translatableAttributes),
                availableLocales: $availableLocales,
            );
        }

        return new ResolvedTranslation(
            requestedLocale: $requestedLocale,
            resolvedLocale: null,
            isFallback: false,
            isMissing: true,
            fields: [],
            availableLocales: $availableLocales,
        );
    }

    public function learningFallbackLocale(?string $courseLanguageCode): ?string
    {
        return $courseLanguageCode !== null && $courseLanguageCode !== ''
            ? strtolower($courseLanguageCode)
            : null;
    }

    public function referenceFallbackLocale(): string
    {
        return \App\Support\ActiveSiteLocales::deploymentDefault();
    }

    /**
     * @param  Collection<string, Model>  $indexed
     * @return list<string>
     */
    private function availableLocales(Collection $indexed, string $entityType, bool $completeOnly): array
    {
        return $indexed
            ->filter(function (Model $row) use ($entityType, $completeOnly) {
                if (! $completeOnly) {
                    return true;
                }

                return TranslationCompleteness::isComplete($row, $entityType);
            })
            ->keys()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $attributes
     * @return array<string, mixed>
     */
    private function fieldsFromRow(Model $row, array $attributes): array
    {
        $fields = [];
        foreach ($attributes as $attribute) {
            $fields[$attribute] = $row->getAttribute($attribute);
        }

        return $fields;
    }
}