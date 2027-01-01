<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Services\TranslationWriteService;
use App\Support\ActiveSiteLocales;
use App\Support\RoleHelper;
use Illuminate\Validation\Rule;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    use ApiResponse;

    public function __construct(
        private SettingsService $settings,
        private TranslationWriteService $translations,
    ) {
    }

    public function show(Request $request)
    {
        $user = $request->user('sanctum');
        $admin = $user && RoleHelper::isAdmin($user);
        $payload = $this->settings->publicSettings($admin);
        if ($admin) {
            $payload['contact_email'] = $this->settings->get('contact_email');
        }

        return $this->successResponse($payload, api_message('settings_retrieved_successfully'));
    }

    public function update(Request $request)
    {
        $writer = $this->translations;
        $validated = $request->validate(array_merge([
            'logo_url' => 'nullable|string|max:500',
            'mobile_logo_url' => 'nullable|string|max:500',
            'dark_logo_url' => 'nullable|string|max:500',
            'dark_mobile_logo_url' => 'nullable|string|max:500',
            'favicon_url' => 'nullable|string|max:500',
            'logo_display_mode' => 'nullable|in:image,text',
            'logo_height_desktop' => 'nullable|integer|min:16|max:96',
            'logo_height_mobile' => 'nullable|integer|min:16|max:96',
            'logo_show_site_name' => 'sometimes|boolean',
            'primary_color' => 'nullable|string|max:20',
            'accent_color' => 'nullable|string|max:20',
            'hero_image_url' => 'nullable|string|max:500',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:40',
            'default_language' => ['nullable', Rule::in(ActiveSiteLocales::codes())],
            'video_providers' => 'nullable|array',
            'video_providers.*' => 'in:self_hosted,gumlet',
            'search_indexing_enabled' => 'sometimes|boolean',
        ], $writer->nestedTranslationRules(SettingsService::TRANSLATED_FIELDS, 500), $writer->prohibitedLegacyRules([
            'site_name', 'site_name_ar', 'site_tagline', 'site_tagline_ar',
            'hero_title', 'hero_title_ar', 'hero_subtitle', 'hero_subtitle_ar',
            'footer_text', 'footer_text_ar',
        ])));

        if (isset($validated['video_providers'])) {
            $validated['video_providers'] = implode(',', $validated['video_providers']);
        }

        if (array_key_exists('search_indexing_enabled', $validated)) {
            $validated['search_indexing_enabled'] = $request->boolean('search_indexing_enabled');
        }

        if (array_key_exists('logo_show_site_name', $validated)) {
            $validated['logo_show_site_name'] = $request->boolean('logo_show_site_name');
        }

        if ($request->has('translations')) {
            $validated['translations'] = $this->settingsTranslationInput($request->input('translations'));
        }

        $this->settings->setMany($validated);

        return $this->successResponse($this->settings->publicSettings(true), api_message('settings_updated_successfully'));
    }

    /**
     * Preserve explicit empty strings from the request body (middleware may null them before validation).
     *
     * @return array<string, array<string, string>>|null
     */
    private function settingsTranslationInput(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $this->translations->assertActiveLocales($raw);

        $out = [];
        foreach ($raw as $locale => $fields) {
            if (! is_array($fields)) {
                continue;
            }

            $localeKey = strtolower((string) $locale);
            $row = [];
            foreach (SettingsService::TRANSLATED_FIELDS as $field) {
                if (array_key_exists($field, $fields)) {
                    $row[$field] = $fields[$field] === null ? '' : (string) $fields[$field];
                }
            }

            if ($row !== []) {
                $out[$localeKey] = $row;
            }
        }

        return $out;
    }
}
