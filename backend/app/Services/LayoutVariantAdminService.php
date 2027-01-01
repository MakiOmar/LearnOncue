<?php

namespace App\Services;

use App\Models\LayoutRegion;
use App\Models\LayoutVariant;
use App\Models\LayoutVariantTranslation;
use App\Models\Menu;
use App\Support\ActiveSiteLocales;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LayoutVariantAdminService
{
    public function __construct(private MenuResolver $menus)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function regionsWithVariants(): array
    {
        return LayoutRegion::query()
            ->with(['variants' => fn ($q) => $q->orderBy('sort_order')->with('translations')])
            ->orderBy('key')
            ->get()
            ->map(fn (LayoutRegion $region) => [
                'id' => $region->id,
                'key' => $region->key,
                'name' => $region->name,
                'variants' => $region->variants->map(fn (LayoutVariant $variant) => $this->variantSummary($variant))->values()->all(),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function variantDetail(LayoutVariant $variant): array
    {
        $variant->load(['translations', 'region']);

        $menus = Menu::query()->orderBy('name')->get(['id', 'key', 'name']);

        return array_merge($this->variantSummary($variant), [
            'region_key' => $variant->region?->key,
            'style' => $variant->style ?? (object) [],
            'config' => $variant->config ?? (object) [],
            'translations' => $this->translationMap($variant),
            'menus' => $menus,
            'menu_previews' => $this->menuPreviews($variant),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createVariant(LayoutRegion $region, array $data): LayoutVariant
    {
        $variant = LayoutVariant::create([
            'layout_region_id' => $region->id,
            'name' => $data['name'],
            'is_active' => false,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'style' => $data['style'] ?? [],
            'config' => $data['config'] ?? [],
        ]);

        $this->syncTranslations($variant, $data['translations'] ?? []);
        \App\Support\PublicCache::bump();

        return $variant->fresh(['translations', 'region']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateVariant(LayoutVariant $variant, array $data): LayoutVariant
    {
        $variant->fill([
            'name' => $data['name'] ?? $variant->name,
            'sort_order' => $data['sort_order'] ?? $variant->sort_order,
            'style' => $data['style'] ?? $variant->style,
            'config' => $data['config'] ?? $variant->config,
        ]);
        $variant->save();

        if (isset($data['translations'])) {
            $this->syncTranslations($variant, $data['translations']);
        }

        \App\Support\PublicCache::bump();

        return $variant->fresh(['translations', 'region']);
    }

    public function activate(LayoutVariant $variant): void
    {
        DB::transaction(function () use ($variant) {
            LayoutVariant::query()
                ->where('layout_region_id', $variant->layout_region_id)
                ->update(['is_active' => false]);
            $variant->is_active = true;
            $variant->save();
            \App\Support\PublicCache::bump();
        });
    }

    public function deleteVariant(LayoutVariant $variant): void
    {
        if ($variant->is_active) {
            throw ValidationException::withMessages([
                'variant' => [api_message('active_variant_cannot_be_deleted')],
            ]);
        }

        $variant->delete();
        \App\Support\PublicCache::bump();
    }

    /**
     * @param  array<string, array<string, mixed>>  $translations
     */
    private function syncTranslations(LayoutVariant $variant, array $translations): void
    {
        foreach (ActiveSiteLocales::codes() as $locale) {
            $fields = $translations[$locale] ?? [];
            LayoutVariantTranslation::updateOrCreate(
                ['layout_variant_id' => $variant->id, 'locale' => $locale],
                [
                    'tagline' => $fields['tagline'] ?? null,
                    'footer_line' => $fields['footer_line'] ?? null,
                ],
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function variantSummary(LayoutVariant $variant): array
    {
        return [
            'id' => $variant->id,
            'layout_region_id' => $variant->layout_region_id,
            'name' => $variant->name,
            'is_active' => $variant->is_active,
            'sort_order' => $variant->sort_order,
        ];
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    private function translationMap(LayoutVariant $variant): array
    {
        $map = [];
        foreach (ActiveSiteLocales::codes() as $locale) {
            $row = $variant->translations->firstWhere('locale', $locale);
            $map[$locale] = [
                'tagline' => $row?->tagline,
                'footer_line' => $row?->footer_line,
            ];
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    private function menuPreviews(LayoutVariant $variant): array
    {
        $previews = [];
        $config = $variant->config ?? [];
        foreach ($config as $slot => $menuId) {
            $menu = Menu::query()->find($menuId);
            if (! $menu) {
                continue;
            }
            $previews[$slot] = [
                'menu_id' => $menu->id,
                'menu_key' => $menu->key,
                'menu_name' => $menu->name,
                'items_en' => $this->menus->resolveMenu($menu, 'en'),
                'items_ar' => $this->menus->resolveMenu($menu, 'ar'),
            ];
        }

        return $previews;
    }
}