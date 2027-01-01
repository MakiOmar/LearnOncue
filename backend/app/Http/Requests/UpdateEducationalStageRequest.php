<?php

namespace App\Http\Requests;

use App\Models\EducationalStage;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEducationalStageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $stage = $this->route('educationalStage');

        return $stage instanceof EducationalStage
            && ($this->user()?->can('update', $stage) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'order' => 'sometimes|required|integer|min:1',
            'is_active' => 'boolean',
            'image_url' => 'nullable|url:http,https|max:500',
        ], $translations->nestedTranslationRules(['name', 'description'], 65535));
    }
}
