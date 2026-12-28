<?php

namespace App\Support;

use App\Models\SiteLanguage;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Cache;

class ActiveSiteLocales
{
    private const CACHE_KEY = 'site_languages:active_codes:v1';

    /**
     * @return list<string>
     */
    public static function codes(): array
    {
        $codes = Cache::remember(self::CACHE_KEY, 3600, function () {
            $active = SiteLanguage::query()->active()->orderBy('sort_order')->pluck('code')->all();

            if ($active !== []) {
                return $active;
            }

            $default = strtolower((string) app(SettingsService::class)->get('default_language', 'ar'));

            return $default !== '' ? [$default] : ['ar'];
        });

        return array_values($codes);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function deploymentDefault(): string
    {
        $active = self::codes();
        $fromSettings = (string) app(SettingsService::class)->get('default_language', 'ar');
        $normalized = strtolower(substr(trim($fromSettings), 0, 5));

        if (in_array($normalized, $active, true)) {
            return $normalized;
        }

        $siteDefault = SiteLanguage::query()->active()->where('is_default', true)->value('code');
        if (is_string($siteDefault) && in_array($siteDefault, $active, true)) {
            return $siteDefault;
        }

        return $active[0] ?? 'ar';
    }

    public static function isActive(string $locale): bool
    {
        return in_array(strtolower($locale), self::codes(), true);
    }
}