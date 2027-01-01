<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Services\SettingsService;
use App\Services\TranslationWriteService;
use App\Support\RoleHelper;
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
            $payload['delete_user_content'] = $this->settings->deletesUserContent();
        }

        return $this->successResponse($payload, api_message('settings_retrieved_successfully'));
    }

    public function update(UpdateSettingsRequest $request)
    {
        $validated = $request->validated();

        if (isset($validated['video_providers'])) {
            $validated['video_providers'] = implode(',', $validated['video_providers']);
        }

        if (array_key_exists('search_indexing_enabled', $validated)) {
            $validated['search_indexing_enabled'] = $request->boolean('search_indexing_enabled');
        }

        if (array_key_exists('delete_user_content', $validated)) {
            $validated['delete_user_content'] = $request->boolean('delete_user_content');
        }

        if (array_key_exists('logo_show_site_name', $validated)) {
            $validated['logo_show_site_name'] = $request->boolean('logo_show_site_name');
        }

        if ($request->has('translations')) {
            $validated['translations'] = $this->settingsTranslationInput($request->input('translations'));
        }

        $this->settings->setMany($validated);

        $payload = $this->settings->publicSettings(true);
        $payload['delete_user_content'] = $this->settings->deletesUserContent();

        return $this->successResponse($payload, api_message('settings_updated_successfully'));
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
