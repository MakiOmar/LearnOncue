<?php

namespace App\Http\Requests;

use App\Services\SettingsService;
use App\Services\TranslationWriteService;
use App\Support\ActiveSiteLocales;
use App\Support\RoleHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return RoleHelper::isAdmin($this->user());
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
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
            'delete_user_content' => 'sometimes|boolean',
        ], $translations->nestedTranslationRules(SettingsService::TRANSLATED_FIELDS, 500), $translations->prohibitedLegacyRules([
            'site_name', 'site_name_ar', 'site_tagline', 'site_tagline_ar',
            'hero_title', 'hero_title_ar', 'hero_subtitle', 'hero_subtitle_ar',
            'footer_text', 'footer_text_ar',
        ]));
    }
}
