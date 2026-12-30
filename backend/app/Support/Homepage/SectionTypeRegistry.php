<?php

namespace App\Support\Homepage;

final class SectionTypeRegistry
{
    /**
     * @return array<string, array{
     *     label: string,
     *     is_singleton: bool,
     *     has_items: bool,
     *     record_type: ?string,
     *     section_fields: list<string>,
     *     item_fields: list<string>,
     * }>
     */
    public static function all(): array
    {
        return [
            'hero' => [
                'label' => 'Hero',
                'is_singleton' => true,
                'has_items' => false,
                'record_type' => null,
                'section_fields' => ['title', 'subtitle', 'primary_button_label', 'secondary_button_label'],
                'section_config_fields' => ['video_url', 'primary_button_route', 'secondary_button_route'],
                'item_fields' => [],
            ],
            'teachers' => [
                'label' => 'Teachers spotlight',
                'is_singleton' => true,
                'has_items' => true,
                'record_type' => 'teacher',
                'section_fields' => ['eyebrow', 'title', 'body', 'badge', 'subtitle', 'primary_button_label'],
                'section_config_fields' => ['image_url', 'primary_button_route'],
                'item_fields' => ['title', 'description'],
            ],
            'stages' => [
                'label' => 'Educational stages',
                'is_singleton' => false,
                'has_items' => false,
                'record_type' => 'educational_stage',
                'section_fields' => ['title', 'subtitle', 'promo_subline', 'primary_button_label'],
                'section_config_fields' => ['primary_button_route'],
                'item_fields' => [],
            ],
            'subjects' => [
                'label' => 'Subjects and courses',
                'is_singleton' => false,
                'has_items' => false,
                'record_type' => 'subject',
                'section_fields' => ['title', 'subtitle'],
                'item_fields' => [],
            ],
            'features' => [
                'label' => 'Feature cards',
                'is_singleton' => false,
                'has_items' => true,
                'record_type' => null,
                'section_fields' => ['title'],
                'section_config_fields' => ['image_url'],
                'item_fields' => ['title', 'description'],
                'item_config_fields' => ['icon'],
            ],
        ];
    }

    public static function has(string $type): bool
    {
        return array_key_exists($type, self::all());
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    public static function isSingleton(string $type): bool
    {
        return (bool) (self::get($type)['is_singleton'] ?? false);
    }
}