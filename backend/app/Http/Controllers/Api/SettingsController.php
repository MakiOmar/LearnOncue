<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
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
        $payload = $this->settings->publicSettings();
        $user = $request->user('sanctum');
        if ($user && in_array($user->role, ['admin', 'platform_admin'], true)) {
            $payload['contact_email'] = $this->settings->get('contact_email');
        }

        return $this->successResponse($payload, 'Settings retrieved successfully');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'site_name' => 'sometimes|required|string|max:255',
            'site_name_ar' => 'nullable|string|max:255',
            'site_tagline' => 'nullable|string|max:255',
            'site_tagline_ar' => 'nullable|string|max:255',
            'logo_url' => 'nullable|string|max:500',
            'primary_color' => 'nullable|string|max:20',
            'accent_color' => 'nullable|string|max:20',
            'hero_title' => 'nullable|string|max:255',
            'hero_title_ar' => 'nullable|string|max:255',
            'hero_subtitle' => 'nullable|string|max:500',
            'hero_subtitle_ar' => 'nullable|string|max:500',
            'hero_image_url' => 'nullable|string|max:500',
            'footer_text' => 'nullable|string|max:500',
            'footer_text_ar' => 'nullable|string|max:500',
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
        ]);

        if (isset($validated['video_providers'])) {
            $validated['video_providers'] = implode(',', $validated['video_providers']);
        }

        if (array_key_exists('search_indexing_enabled', $validated)) {
            $validated['search_indexing_enabled'] = $request->boolean('search_indexing_enabled');
        }

        $this->settings->setMany($validated);

        return $this->successResponse($this->settings->publicSettings(), 'Settings updated successfully');
    }
}
