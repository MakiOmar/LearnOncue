<?php

namespace App\Services;

use App\Models\LayoutRegion;
use App\Models\LayoutVariant;
use App\Models\Menu;
use App\Support\PublicCache;
use Illuminate\Support\Facades\Cache;

class SiteChromeService
{
    public function __construct(private MenuResolver $menuResolver) {}

    /**
     * @return array{header: array<string, mixed>|null, footer: array<string, mixed>|null}
     */
    public function publicPayload(string $locale): array
    {
        $locale = strtolower($locale);
        $key = 'public_chrome:'.PublicCache::version().':'.$locale;

        return Cache::remember($key, 60, fn () => [
            'header' => $this->regionPayload('header', $locale),
            'footer' => $this->regionPayload('footer', $locale),
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function regionPayload(string $regionKey, string $locale): ?array
    {
        $region = LayoutRegion::query()->where('key', $regionKey)->first();
        if (! $region) {
            return null;
        }

        $variant = LayoutVariant::query()
            ->where('layout_region_id', $region->id)
            ->where('is_active', true)
            ->with('translations')
            ->first();

        if (! $variant) {
            return null;
        }

        $translation = $variant->translations->firstWhere('locale', $locale);

        $config = $variant->config ?? [];
        $menus = [];

        foreach ($this->menuSlotsForRegion($regionKey) as $slot => $configKey) {
            $menuId = $config[$configKey] ?? null;
            if (! $menuId) {
                continue;
            }
            $menu = Menu::query()->find($menuId);
            if (! $menu) {
                continue;
            }
            $menus[$slot] = $this->menuResolver->resolveMenu($menu, $locale);
        }

        return [
            'variant_id' => $variant->id,
            'name' => $variant->name,
            'style' => $variant->style ?? [],
            'tagline' => $translation?->tagline,
            'footer_line' => $translation?->footer_line,
            'menus' => $menus,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function menuSlotsForRegion(string $regionKey): array
    {
        return match ($regionKey) {
            'header' => [
                'primary' => 'primary_menu_id',
                'mobile' => 'mobile_menu_id',
            ],
            'footer' => [
                'social' => 'social_menu_id',
                'legal' => 'legal_menu_id',
            ],
            default => [],
        };
    }
}