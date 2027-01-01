<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    public function __construct(
        private TranslationWriteService $translations,
        private AcademicYearService $years,
    ) {
    }

    public const TRANSLATED_FIELDS = [
        'site_name',
        'site_tagline',
        'hero_title',
        'hero_subtitle',
        'footer_text',
    ];

    public const DEFAULTS = [
        'logo_url' => '',
        'mobile_logo_url' => '',
        'dark_logo_url' => '',
        'dark_mobile_logo_url' => '',
        'favicon_url' => '',
        'logo_display_mode' => 'image',
        'logo_height_desktop' => '40',
        'logo_height_mobile' => '28',
        'logo_show_site_name' => '0',
        'primary_color' => '#0C2C58',
        'accent_color' => '#34841C',
        'hero_image_url' => '',
        'contact_email' => '',
        'contact_phone' => '',
        'default_language' => 'ar',
        'video_providers' => 'self_hosted,gumlet',
        'search_indexing_enabled' => '1',
        'delete_user_content' => '0',
        'install_completed_at' => '',
        'current_academic_year' => '2026/2027',
    ];

    public function all(): array
    {
        return Cache::remember('site_settings', 60, function () {
            $stored = SiteSetting::query()->pluck('value', 'key')->all();

            return array_merge(self::DEFAULTS, $stored);
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return $all[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        if (in_array($key, self::TRANSLATED_FIELDS, true) || str_ends_with($key, '_ar')) {
            return;
        }

        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : (string) $value]
        );

        Cache::forget('site_settings');
        Cache::forget('site_setting_translations');
        \App\Support\PublicCache::bump();
    }

    public function setMany(array $values): void
    {
        $translations = $values['translations'] ?? null;
        unset($values['translations']);

        foreach ($values as $key => $value) {
            $this->set($key, $value);
        }

        if (is_array($translations)) {
            $this->translations->syncSettings($translations);
            Cache::forget('site_setting_translations');
            \App\Support\PublicCache::bump();
        }
    }

    /**
     * @return array<string, array<string, string|null>>
     */
    public function translationMap(): array
    {
        $rows = Cache::remember('site_setting_translations', 60, function () {
            return \App\Models\SiteSettingTranslation::query()->get()->map(fn ($row) => $row->only(array_merge(['locale'], self::TRANSLATED_FIELDS)))->all();
        });

        $map = [];
        foreach ($rows as $row) {
            $locale = strtolower((string) ($row['locale'] ?? ''));
            if ($locale === '') {
                continue;
            }
            $fields = [];
            foreach (self::TRANSLATED_FIELDS as $field) {
                $fields[$field] = $row[$field] ?? null;
            }
            $map[$locale] = $fields;
        }

        return $map;
    }

    /**
     * @return array<string, string>
     */
    public function resolvedText(?string $locale = null): array
    {
        $locale = strtolower($locale ?: \App\Support\ContentLocaleContext::fromContainer()->resolved);
        $row = $this->translationMap()[$locale] ?? [];
        $resolved = [];
        foreach (self::TRANSLATED_FIELDS as $field) {
            $value = $row[$field] ?? null;
            $resolved[$field] = is_string($value) ? $value : '';
        }

        return $resolved;
    }

    public function isInstallCompleted(): bool
    {
        if (filled($this->get('install_completed_at'))) {
            return true;
        }

        if (User::query()->whereIn('role', ['admin', 'platform_admin'])->exists()) {
            $this->set('install_completed_at', now()->toIso8601String());

            return true;
        }

        return false;
    }

    public function enabledVideoProviders(): array
    {
        $raw = (string) $this->get('video_providers', 'self_hosted,gumlet');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    public function isSearchIndexingEnabled(): bool
    {
        return filter_var($this->get('search_indexing_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public function deletesUserContent(): bool
    {
        return filter_var($this->get('delete_user_content', '0'), FILTER_VALIDATE_BOOLEAN);
    }

    public function publicSettings(bool $includeTranslations = false): array
    {
        $all = $this->all();
        $text = $this->resolvedText();

        $payload = [
            'site_name' => $text['site_name'],
            'site_tagline' => $text['site_tagline'],
            'logo_url' => $all['logo_url'],
            'mobile_logo_url' => $all['mobile_logo_url'],
            'dark_logo_url' => $all['dark_logo_url'] ?? '',
            'dark_mobile_logo_url' => $all['dark_mobile_logo_url'] ?? '',
            'favicon_url' => $all['favicon_url'] ?? '',
            'logo_display_mode' => $all['logo_display_mode'],
            'logo_height_desktop' => (int) $all['logo_height_desktop'],
            'logo_height_mobile' => (int) $all['logo_height_mobile'],
            'logo_show_site_name' => filter_var($all['logo_show_site_name'], FILTER_VALIDATE_BOOLEAN),
            'primary_color' => $all['primary_color'],
            'accent_color' => $all['accent_color'],
            'hero_title' => $text['hero_title'],
            'hero_subtitle' => $text['hero_subtitle'],
            'hero_image_url' => $all['hero_image_url'],
            'footer_text' => $text['footer_text'],
            'contact_phone' => $all['contact_phone'],
            'default_language' => $all['default_language'],
            'video_providers' => $this->enabledVideoProviders(),
            'search_indexing_enabled' => $this->isSearchIndexingEnabled(),
            'install_completed' => $this->isInstallCompleted(),
            'current_academic_year' => $this->years->current(),
        ];

        if ($includeTranslations) {
            $payload['translations'] = $this->translationMap();
        }

        return $payload;
    }
}
