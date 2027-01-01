<?php

namespace App\Support;

use App\Models\User;
use App\Services\TranslationWriteService;

class ContentRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(bool $partial, ?User $user, TranslationWriteService $translations): array
    {
        $required = $partial ? 'sometimes|required' : 'required';

        $rules = [
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'video_url' => 'nullable|url:http,https|max:255',
            'thumbnail_url' => 'nullable|url:http,https|max:255',
            'hosting_type' => 'nullable|string|max:255',
            'hosting_provider' => 'nullable|string|max:255',
            'subject_id' => $required.'|exists:subjects,id',
            'educational_stage_id' => $required.'|exists:educational_stages,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'path_id' => 'nullable|exists:educational_paths,id',
            'school_id' => 'prohibited',
            'teaching_language' => 'sometimes|required|string|max:255',
            'status' => 'sometimes|required|in:draft,published,archived',
            'duration' => 'nullable|integer|min:0|max:86400',
            'education_type' => 'sometimes|required|in:k12,university',
        ];

        if (RoleHelper::isAdmin($user)) {
            $rules['teacher_id'] = ['nullable', 'integer', 'exists:users,id', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }
                $teacher = User::find($value);
                if (! $teacher || ! RoleHelper::isApprovedTeacher($teacher) || ! $teacher->is_active) {
                    $fail(api_message('teacher_must_be_approved_teacher'));
                }
            }];
        } else {
            $rules['teacher_id'] = 'nullable|integer';
        }

        return array_merge($rules, $translations->nestedTranslationRules(['title', 'description'], 5000, ! $partial, ['title']));
    }
}
