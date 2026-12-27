<?php

namespace App\Support;

final class NestedTranslations
{
    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>|null
     */
    public static function pull(array &$validated): ?array
    {
        if (! array_key_exists('translations', $validated)) {
            return null;
        }

        $translations = $validated['translations'];
        unset($validated['translations']);

        return is_array($translations) ? $translations : null;
    }
}