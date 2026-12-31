<?php

namespace App\Services;

use App\Models\Course;
use App\Models\EducationalStage;
use App\Models\LayoutVariant;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\MenuItemTranslation;
use App\Support\ActiveSiteLocales;
use App\Support\MenuCustomUrlValidator;
use App\Support\SitePageRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MenuAdminService
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listMenus(): array
    {
        return Menu::query()
            ->orderBy('name')
            ->get()
            ->map(fn (Menu $menu) => [
                'id' => $menu->id,
                'key' => $menu->key,
                'name' => $menu->name,
                'description' => $menu->description,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function menuDetail(Menu $menu): array
    {
        $menu->load([
            'rootItems.translations',
            'rootItems.children.translations',
        ]);

        return [
            'id' => $menu->id,
            'key' => $menu->key,
            'name' => $menu->name,
            'description' => $menu->description,
            'items' => $menu->rootItems->map(fn (MenuItem $item) => $this->itemPayload($item))->values()->all(),
            'referenced_by_variants' => $this->variantsReferencingMenu($menu),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    public function syncItems(Menu $menu, array $items): void
    {
        DB::transaction(function () use ($menu, $items) {
            $this->validateTree($items);
            $menu->items()->delete();
            foreach ($items as $index => $row) {
                $this->createItemTree($menu, null, $row, (int) ($row['sort_order'] ?? ($index + 1) * 10));
            }
            \App\Support\PublicCache::bump();
        });
    }

    public function assertCanDelete(Menu $menu): void
    {
        $variants = $this->variantsReferencingMenu($menu);
        if ($variants !== []) {
            throw ValidationException::withMessages([
                'menu' => [api_message('menu_assigned_to_layout_variants', ['names' => collect($variants)->pluck('name')->join(', ')])],
            ]);
        }
    }

    /**
     * @return list<array{id: int, name: string, region: string}>
     */
    public function variantsReferencingMenu(Menu $menu): array
    {
        $variants = [];
        foreach (LayoutVariant::query()->with('region')->get() as $variant) {
            $config = $variant->config ?? [];
            foreach ($config as $value) {
                if ((int) $value === $menu->id) {
                    $variants[] = [
                        'id' => $variant->id,
                        'name' => $variant->name,
                        'region' => $variant->region?->key ?? '',
                    ];
                    break;
                }
            }
        }

        return $variants;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function validateTree(array $items, bool $isChild = false): void
    {
        foreach ($items as $row) {
            $type = (string) ($row['target_type'] ?? '');
            if (! in_array($type, ['page', 'course', 'stage', 'custom'], true)) {
                throw ValidationException::withMessages([
                    'items' => [api_message('invalid_menu_item_target')],
                ]);
            }

            if ($type === 'page' && SitePageRegistry::pathFor($row['target_ref'] ?? null) === null) {
                throw ValidationException::withMessages([
                    'items' => [api_message('unknown_page_target')],
                ]);
            }

            if ($type === 'course' && empty($row['target_ref'])) {
                throw ValidationException::withMessages([
                    'items' => [api_message('course_target_required')],
                ]);
            }

            if ($type === 'stage' && empty($row['target_ref'])) {
                throw ValidationException::withMessages([
                    'items' => [api_message('stage_target_required')],
                ]);
            }

            if ($type === 'custom') {
                MenuCustomUrlValidator::validate($row['custom_url'] ?? null);
            }

            $children = $row['children'] ?? [];
            if ($isChild && $children !== []) {
                throw ValidationException::withMessages([
                    'items' => [api_message('menu_items_one_level')],
                ]);
            }

            if (is_array($children) && $children !== []) {
                $this->validateTree($children, true);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function createItemTree(Menu $menu, ?int $parentId, array $row, int $sortOrder): MenuItem
    {
        $item = MenuItem::create([
            'menu_id' => $menu->id,
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'is_visible' => (bool) ($row['is_visible'] ?? true),
            'target_type' => $row['target_type'],
            'target_ref' => $row['target_ref'] ?? null,
            'custom_url' => $row['custom_url'] ?? null,
            'icon' => $row['icon'] ?? null,
            'config' => $row['config'] ?? null,
        ]);

        $this->syncTranslations($item, $row['translations'] ?? []);

        $children = $row['children'] ?? [];
        if (is_array($children)) {
            foreach ($children as $childIndex => $child) {
                $this->createItemTree(
                    $menu,
                    $item->id,
                    $child,
                    (int) ($child['sort_order'] ?? ($childIndex + 1) * 10),
                );
            }
        }

        return $item;
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     */
    private function syncTranslations(MenuItem $item, array $translations): void
    {
        foreach (ActiveSiteLocales::codes() as $locale) {
            $fields = $translations[$locale] ?? [];
            $label = isset($fields['label']) ? (string) $fields['label'] : '';

            MenuItemTranslation::updateOrCreate(
                ['menu_item_id' => $item->id, 'locale' => $locale],
                ['label' => $label],
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function itemPayload(MenuItem $item): array
    {
        $translations = [];
        foreach (ActiveSiteLocales::codes() as $locale) {
            $translations[$locale] = [
                'label' => (string) ($item->translations->firstWhere('locale', $locale)?->label ?? ''),
            ];
        }

        return [
            'id' => $item->id,
            'sort_order' => $item->sort_order,
            'is_visible' => $item->is_visible,
            'target_type' => $item->target_type,
            'target_ref' => $item->target_ref,
            'custom_url' => $item->custom_url,
            'icon' => $item->icon,
            'config' => $item->config ?? (object) [],
            'target_missing' => $this->targetRecordMissing($item),
            'translations' => $translations,
            'children' => $item->children->map(fn (MenuItem $child) => $this->itemPayload($child))->values()->all(),
        ];
    }

    private function targetRecordMissing(MenuItem $item): bool
    {
        return match ($item->target_type) {
            'course' => ! Course::query()
                ->whereKey((int) $item->target_ref)
                ->where('status', 'published')
                ->exists(),
            'stage' => ! EducationalStage::query()
                ->whereKey((int) $item->target_ref)
                ->where('is_active', true)
                ->exists(),
            default => false,
        };
    }
}