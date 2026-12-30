<?php

namespace App\Services\Homepage;

use App\Models\HomepageItem;
use App\Models\HomepageSection;
use App\Support\Homepage\SectionTypeRegistry;

final class HomepageSectionLocaleEvaluator
{
    /**
     * @param  list<array<string, mixed>>  $resolvedRecords
     * @param  list<array<string, mixed>>  $resolvedItems
     */
    public static function hasRenderableContent(
        HomepageSection $section,
        string $locale,
        array $fields,
        array $resolvedRecords,
        array $resolvedItems,
    ): bool {
        if (! SectionTypeRegistry::has($section->type)) {
            return false;
        }

        $def = SectionTypeRegistry::get($section->type);
        $hasAuthored = self::hasNonEmptyAuthored($fields, $def['section_fields'] ?? []);
        $hasItemContent = self::itemsHaveContent($resolvedItems, $def['item_fields'] ?? []);
        $hasRecords = $resolvedRecords !== [];

        $recordType = $def['record_type'] ?? null;

        if ($recordType !== null && ($def['has_items'] ?? false)) {
            return $hasAuthored || $hasItemContent || $hasRecords;
        }

        if ($recordType !== null) {
            return $hasRecords || $hasAuthored;
        }

        if ($def['has_items'] ?? false) {
            return $hasAuthored || $hasItemContent;
        }

        return $hasAuthored;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<string>  $keys
     */
    private static function hasNonEmptyAuthored(array $fields, array $keys): bool
    {
        foreach ($keys as $key) {
            $value = trim((string) ($fields[$key] ?? ''));
            if ($value !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<string>  $itemFieldKeys
     */
    private static function itemsHaveContent(array $items, array $itemFieldKeys): bool
    {
        foreach ($items as $item) {
            $itemFields = $item['fields'] ?? [];
            foreach ($itemFieldKeys as $key) {
                if (trim((string) ($itemFields[$key] ?? '')) !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array{visible: bool, reason: ?string}
     */
    public static function dashboardStatus(
        HomepageSection $section,
        string $locale,
        array $fields,
        array $resolvedRecords,
        array $resolvedItems,
    ): array {
        if (! $section->is_visible) {
            return ['visible' => false, 'reason' => 'hidden'];
        }

        if (! self::hasRenderableContent($section, $locale, $fields, $resolvedRecords, $resolvedItems)) {
            return ['visible' => false, 'reason' => 'no_locale_content'];
        }

        return ['visible' => true, 'reason' => null];
    }

    /**
     * @param  iterable<int, HomepageItem>  $items
     * @return array<string, string>
     */
    public static function itemFieldsForLocale(iterable $items, string $locale, array $fieldKeys): array
    {
        $out = [];
        foreach ($fieldKeys as $key) {
            $out[$key] = '';
        }

        return $out;
    }
}