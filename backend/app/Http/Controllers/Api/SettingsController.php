<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use App\Services\TranslationWriteService;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    use ApiResponse;

    public function __construct(private SettingsService $settings)
    {
    }

    public function show(Request $request)
    {
        $user = $request->user('sanctum');
        $admin = $user && RoleHelper::isAdmin($user);
        $payload = $this->settings->publicSettings($admin);
        if ($admin) {
            $payload['contact_email'] = $this->settings->get('contact_email');
        }

        return $this->successResponse($payload, 'Settings retrieved successfully');
    }

    public function update(Request $request)
    {
        $writer = app(TranslationWriteService::class);
        $validated = $request->validate(array_merge([
            'logo_url' => 'nullable|string|max:500',
            'mobile_logo_url' => 'nullable|string|max:500',
            'primary_color' => 'nullable|string|max:20',
            'accent_color' => 'nullable|string|max:20',
            'hero_image_url' => 'nullable|string|max:500',
            'social_facebook' => 'nullable|string|max:500',
            'social_x' => 'nullable|string|max:500',
            'social_youtube' => 'nullable|string|max:500',
            'social_instagram' => 'nullable|string|max:500',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:40',
            'default_language' => 'nullable|in:ar,en',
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

        $this->settings->setMany($validated);

        return $this->successResponse($this->settings->publicSettings(true), 'Settings updated successfully');
    }
}
