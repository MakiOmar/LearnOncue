<?php

namespace App\Services\Homepage;

use App\Models\HomepageItem;
use App\Models\HomepageItemTranslation;
use App\Models\HomepageSection;
use App\Models\HomepageSectionTranslation;
use App\Services\HomepageSectionService;
use App\Support\ActiveSiteLocales;
use App\Support\Homepage\SectionTypeRegistry;
use App\Support\MenuCustomUrlValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HomepageSectionAdminService
{
    public function __construct(
        private HomepageSectionResolver $resolver,
        private HomepageSectionService $sectionCreator,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function index(): array
    {
        $sections = HomepageSection::query()->orderBy('sort_order')->with(['translations', 'items.translations'])->get();
        $this->resolver->preloadSelectionRecords($sections);
        $locales = ActiveSiteLocales::codes();
        $out = [];

        foreach ($sections as $section) {
            $localeStatus = [];
            foreach ($locales as $locale) {
                $fields = $this->resolver->sectionFields($section, $locale) ?? [];
                $items = $this->resolver->resolveItems($section, $locale);
                $records = $this->resolver->resolveSelectionRecords($section, $locale);
                $localeStatus[$locale] = HomepageSectionLocaleEvaluator::dashboardStatus(
                    $section,
                    $locale,
                    $fields,
                    $records,
                    $items,
                );
            }

            $out[] = [
                'id' => $section->id,
                'key' => $section->key,
                'type' => $section->type,
                'sort_order' => $section->sort_order,
                'is_visible' => $section->is_visible,
                'config' => $section->config ?? (object) [],
                'locale_status' => $localeStatus,
                'type_meta' => SectionTypeRegistry::get($section->type),
            ];
        }

        return $out;
    }

    /**
     * @return array<string, mixed>
     */
    public function show(HomepageSection $section): array
    {
        $section->load(['translations', 'items.translations']);
        $translations = [];
        foreach (ActiveSiteLocales::codes() as $locale) {
            $row = $section->translations->firstWhere('locale', $locale);
            $translations[$locale] = $row ? $row->only(array_merge(
                ['locale'],
                SectionTypeRegistry::get($section->type)['section_fields'] ?? [],
            )) : ['locale' => $locale];
        }

        return [
            'id' => $section->id,
            'key' => $section->key,
            'type' => $section->type,
            'sort_order' => $section->sort_order,
            'is_visible' => $section->is_visible,
            'config' => $section->config ?? (object) [],
            'translations' => $translations,
            'items' => $section->items->sortBy('sort_order')->values()->map(fn (HomepageItem $item) => $this->itemPayload($item))->all(),
            'type_meta' => SectionTypeRegistry::get($section->type),
            'addable_types' => $this->addableTypes(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(string $type, array $data = []): HomepageSection
    {
        if (! SectionTypeRegistry::has($type)) {
            throw ValidationException::withMessages(['type' => [api_message('unknown_section_type')]]);
        }

        $section = $this->sectionCreator->create([
            'key' => $data['key'] ?? ($type.'-'.substr(uniqid(), -6)),
            'type' => $type,
            'sort_order' => (int) ($data['sort_order'] ?? ((int) HomepageSection::max('sort_order')) + 10),
            'is_visible' => (bool) ($data['is_visible'] ?? true),
            'config' => $data['config'] ?? [],
        ]);

        \App\Support\PublicCache::bump();

        return $section;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(HomepageSection $section, array $data): HomepageSection
    {
        foreach (['primary_button_route', 'secondary_button_route'] as $key) {
            $route = $data['config'][$key] ?? null;
            if ($route !== null && $route !== '') {
                MenuCustomUrlValidator::validate(is_string($route) ? $route : null, "config.{$key}");
            }
        }

        $section->fill([
            'sort_order' => $data['sort_order'] ?? $section->sort_order,
            'is_visible' => array_key_exists('is_visible', $data) ? (bool) $data['is_visible'] : $section->is_visible,
            'config' => $data['config'] ?? $section->config,
        ]);
        $section->save();
        \App\Support\PublicCache::bump();

        return $section->fresh(['translations', 'items.translations']);
    }

    /**
     * @param  list<array{id: int, sort_order: int}>  $order
     */
    public function reorder(array $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order as $row) {
                HomepageSection::query()->whereKey($row['id'])->update(['sort_order' => (int) $row['sort_order']]);
            }
            \App\Support\PublicCache::bump();
        });
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function saveLocale(HomepageSection $section, string $locale, array $fields, ?array $items = null): void
    {
        $locale = strtolower($locale);
        if (! in_array($locale, ActiveSiteLocales::codes(), true)) {
            throw ValidationException::withMessages(['locale' => [api_message('unknown_locale')]]);
        }

        $def = SectionTypeRegistry::get($section->type);
        if (! $def) {
            throw ValidationException::withMessages(['type' => [api_message('unknown_section_type')]]);
        }

        DB::transaction(function () use ($section, $locale, $fields, $items, $def) {
            $attributes = ['homepage_section_id' => $section->id, 'locale' => $locale];
            $values = [];
            foreach ($def['section_fields'] as $key) {
                $values[$key] = array_key_exists($key, $fields) ? (string) $fields[$key] : '';
            }
            HomepageSectionTranslation::updateOrCreate($attributes, $values);

            if (is_array($items) && ($def['has_items'] ?? false)) {
                $this->saveItemsForLocale($section, $items, $locale, $def['item_fields']);
            }

            \App\Support\PublicCache::bump();
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<string>  $fieldKeys
     */
    private function saveItemsForLocale(HomepageSection $section, array $items, string $locale, array $fieldKeys): void
    {
        $keptIds = [];

        foreach ($items as $index => $row) {
            $itemId = $row['id'] ?? null;
            $payload = [
                'homepage_section_id' => $section->id,
                'sort_order' => (int) ($row['sort_order'] ?? ($index + 1) * 10),
                'is_visible' => (bool) ($row['is_visible'] ?? true),
                'image_url' => $row['image_url'] ?? null,
                'link_url' => $row['link_url'] ?? null,
                'config' => $row['config'] ?? null,
            ];
            if (array_key_exists('icon', $row)) {
                $payload['icon'] = $row['icon'] !== '' && $row['icon'] !== null ? (string) $row['icon'] : null;
            }

            if ($itemId) {
                $item = HomepageItem::query()->where('homepage_section_id', $section->id)->whereKey($itemId)->firstOrFail();
                if (! array_key_exists('icon', $row)) {
                    $payload['icon'] = $item->icon;
                }
                $item->fill($payload);
                $item->save();
            } else {
                $item = HomepageItem::create($payload);
            }

            $keptIds[] = $item->id;

            $itemFields = $row['fields'] ?? ($row['translations'][$locale] ?? []);
            $values = [];
            foreach ($fieldKeys as $key) {
                $values[$key] = array_key_exists($key, $itemFields) ? (string) $itemFields[$key] : '';
            }

            HomepageItemTranslation::updateOrCreate(
                ['homepage_item_id' => $item->id, 'locale' => $locale],
                $values,
            );
        }

        if ($keptIds !== []) {
            $section->items()->whereNotIn('id', $keptIds)->delete();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function itemPayload(HomepageItem $item): array
    {
        $translations = [];
        foreach (ActiveSiteLocales::codes() as $locale) {
            $row = $item->translations->firstWhere('locale', $locale);
            $translations[$locale] = [
                'title' => $row?->title,
                'description' => $row?->description,
                'label' => $row?->label ?? null,
            ];
        }

        return [
            'id' => $item->id,
            'sort_order' => $item->sort_order,
            'is_visible' => $item->is_visible,
            'image_url' => $item->image_url,
            'link_url' => $item->link_url,
            'icon' => $item->icon,
            'config' => $item->config ?? (object) [],
            'translations' => $translations,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function addableTypes(): array
    {
        $existingSingletons = HomepageSection::query()
            ->whereIn('type', collect(SectionTypeRegistry::all())->filter(fn ($d) => $d['is_singleton'])->keys())
            ->pluck('type')
            ->all();

        return collect(SectionTypeRegistry::all())
            ->reject(fn ($def, $type) => $def['is_singleton'] && in_array($type, $existingSingletons, true))
            ->map(fn ($def, $type) => ['type' => $type, ...$def])
            ->values()
            ->all();
    }
}