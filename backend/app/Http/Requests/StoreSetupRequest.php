<?php

namespace App\Http\Requests;

use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class StoreSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'admin_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255|unique:users,email',
            'admin_password' => 'required|string|min:8|confirmed',
            'default_language' => 'nullable|in:ar,en',
            'site_name' => 'prohibited',
            'site_name_ar' => 'prohibited',
        ], $translations->nestedTranslationRules(['site_name'], 255, true, ['site_name']));
    }
}
