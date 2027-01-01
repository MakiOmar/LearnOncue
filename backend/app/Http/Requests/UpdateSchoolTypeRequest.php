<?php

namespace App\Http\Requests;

use App\Models\SchoolType;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schoolType = $this->route('schoolType');

        return $schoolType instanceof SchoolType
            && ($this->user()?->can('update', $schoolType) ?? false);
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
        ], $translations->nestedTranslationRules(['name', 'description'], 65535));
    }
}
