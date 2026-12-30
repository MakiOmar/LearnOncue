<?php

namespace App\Services;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    public const DEFAULTS = [
        'site_name' => 'LearnOnCue',
        'site_name_ar' => 'LearnOnCue',
        'site_tagline' => 'منصة التعلم متعددة المعلمين',
        'site_tagline_ar' => 'منصة التعلم متعددة المعلمين',
        'logo_url' => '',
        'primary_color' => '#1E1B4B',
        'accent_color' => '#0D9488',
        'hero_title' => 'تعلم تفاعلي يجمع نخبة المعلمين',
        'hero_title_ar' => 'تعلم تفاعلي يجمع نخبة المعلمين',
        'hero_subtitle' => 'دورات منشورة من معلمين معتمدين، مع دروس واختبارات ومتابعة للتقدم.',
        'hero_subtitle_ar' => 'دورات منشورة من معلمين معتمدين، مع دروس واختبارات ومتابعة للتقدم.',
        'hero_image_url' => '',
        'footer_text' => 'منصة تعليمية تربط الطلاب بالمعلمين المعتمدين في كتالوج واحد.',
        'footer_text_ar' => 'منصة تعليمية تربط الطلاب بالمعلمين المعتمدين في كتالوج واحد.',
        'social_facebook' => '',
        'social_x' => '',
        'social_youtube' => '',
        'social_instagram' => '',
        'contact_email' => '',
        'contact_phone' => '',
        'default_language' => 'ar',
        'video_providers' => 'self_hosted,gumlet',
        'search_indexing_enabled' => '1',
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

        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => is_array($value) ? json_encode($value) : (string) $value]
        );

        Cache::forget('site_settings');
    }

    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value);
        }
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

    public function publicSettings(): array
    {
        $all = $this->all();

        return [
            'site_name' => $all['site_name'],
            'site_name_ar' => $all['site_name_ar'],
            'site_tagline' => $all['site_tagline'],
            'site_tagline_ar' => $all['site_tagline_ar'],
            'logo_url' => $all['logo_url'],
            'primary_color' => $all['primary_color'],
            'accent_color' => $all['accent_color'],
            'hero_title' => $all['hero_title'],
            'hero_title_ar' => $all['hero_title_ar'],
            'hero_subtitle' => $all['hero_subtitle'],
            'hero_subtitle_ar' => $all['hero_subtitle_ar'],
            'hero_image_url' => $all['hero_image_url'],
            'footer_text' => $all['footer_text'],
            'footer_text_ar' => $all['footer_text_ar'],
            'social_facebook' => $all['social_facebook'],
            'social_x' => $all['social_x'],
            'social_youtube' => $all['social_youtube'],
            'social_instagram' => $all['social_instagram'],
            'contact_phone' => $all['contact_phone'],
            'default_language' => $all['default_language'],
            'video_providers' => $this->enabledVideoProviders(),
            'search_indexing_enabled' => $this->isSearchIndexingEnabled(),
            'install_completed' => $this->isInstallCompleted(),
            'current_academic_year' => app(AcademicYearService::class)->current(),
        ];
    }
}
