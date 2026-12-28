<?php

namespace App\Support;

class SubjectRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(bool $partial, ?int $subjectId): array
    {
        $name = $partial ? 'sometimes|required|string|max:255' : 'required|string|max:255';
        $code = 'nullable|string|max:20|unique:subjects,code';
        if ($subjectId) {
            $code .= ','.$subjectId;
        }

        return [
            'name' => 'nullable|string|max:255',
            'name_ar' => $name,
            'name_en' => $name,
            'code' => $code,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'level_ids' => 'nullable|array',
            'level_ids.*' => 'exists:levels,id',
            'required_levels' => 'nullable|array',
            'required_levels.*' => 'exists:levels,id',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'required_stages' => 'nullable|array',
            'required_stages.*' => 'exists:educational_stages,id',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'educational_path_ids' => 'nullable|array',
            'educational_path_ids.*' => 'exists:educational_paths,id',
            'required_paths' => 'nullable|array',
            'required_paths.*' => 'exists:educational_paths,id',
        ];
    }
}
