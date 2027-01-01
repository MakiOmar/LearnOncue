<?php

namespace App\Http\Requests;

use App\Models\SchoolType;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class StoreSchoolTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', SchoolType::class) ?? false;
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'category' => 'nullable|string|max:255',
            'teaching_language' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ], $translations->nestedTranslationRules(['name', 'description'], 65535, true, ['name']));
    }
}
