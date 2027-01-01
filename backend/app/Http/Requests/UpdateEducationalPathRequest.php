<?php

namespace App\Http\Requests;

use App\Models\EducationalPath;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEducationalPathRequest extends FormRequest
{
    public function authorize(): bool
    {
        $path = $this->route('educationalPath');

        return $path instanceof EducationalPath
            && ($this->user()?->can('update', $path) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'path_type' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'level_ids' => 'nullable|array',
            'level_ids.*' => 'exists:levels,id',
            'required_levels' => 'nullable|array',
            'required_levels.*' => 'exists:levels,id',
        ], $translations->nestedTranslationRules(['name'], 255));
    }
}
