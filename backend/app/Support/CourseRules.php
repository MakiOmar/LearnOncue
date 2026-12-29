<?php

namespace App\Support;

use App\Models\Course;
use App\Models\User;
use App\Rules\EducationalStageBelongsToSchoolType;
use App\Services\TranslationWriteService;
use Illuminate\Validation\Rule;

class CourseRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(bool $partial, ?Course $course, ?User $user, mixed $schoolTypeId): array
    {
        $required = $partial ? 'sometimes|required' : 'required';
        $slugUnique = Rule::unique('courses', 'slug');
        if ($course) {
            $slugUnique = $slugUnique->ignore($course->id);
        }

        $rules = [
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'slug' => ['nullable', 'string', 'max:255', $slugUnique],
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'thumbnail' => 'nullable|url:http,https|max:500',
            'thumbnail_alt' => 'nullable|string|max:500',
            'cover_image' => 'nullable|url:http,https|max:500',
            'instructor_id' => [$partial ? 'sometimes' : 'nullable', 'integer', 'exists:users,id'],
            'educational_stage_id' => [$partial ? 'sometimes' : 'required', 'required', 'exists:educational_stages,id', new EducationalStageBelongsToSchoolType($schoolTypeId)],
            'school_type_id' => $required.'|exists:school_types,id',
            'level_id' => $required.'|exists:levels,id',
            'subject_id' => $required.'|exists:subjects,id',
            'language_code' => $required.'|exists:site_languages,code',
            'price' => $required.'|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'currency_id' => 'nullable|integer|exists:currencies,id',
            'pricing_type' => $required.'|in:free,paid,subscription',
            'status' => ($partial ? 'sometimes|' : 'nullable|').'required|in:draft,published,archived',
            'duration_hours' => 'nullable|integer|min:0',
            'is_certificate_available' => 'boolean',
            'certificate_template' => 'nullable|string',
            'tags' => 'nullable|array',
            'prerequisites' => 'nullable|array',
            'learning_objectives' => 'nullable|array',
            'target_audience' => 'nullable|array',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'nullable|string',
            'faqs.*.answer' => 'nullable|string',
            'seo' => 'nullable|array',
            'seo.meta_title' => 'nullable|string|max:255',
            'seo.meta_description' => 'nullable|string|max:500',
            'seo.meta_keywords' => 'nullable|string|max:500',
            'seo.og_title' => 'nullable|string|max:255',
            'seo.og_description' => 'nullable|string|max:500',
            'seo.og_image' => 'nullable|string|max:500',
            'settings' => 'nullable|array',
            'settings.max_students' => 'nullable|integer|min:0',
            'settings.auto_enroll' => 'nullable|boolean',
            'settings.require_approval' => 'nullable|boolean',
            'settings.access_duration' => 'nullable|integer|min:0',
            'settings.access_duration_unit' => 'nullable|in:days,months,years',
            'settings.drip_content' => 'nullable|boolean',
            'settings.completion_percentage' => 'nullable|integer|min:0|max:100',
            'settings.require_quiz_pass' => 'nullable|boolean',
            'educational_path_ids' => 'nullable|array',
            'educational_path_ids.*' => 'exists:educational_paths,id',
            'school_id' => 'prohibited',
        ];

        if (! $partial) {
            $rules['status'] = 'nullable|in:draft,published,archived';
        }

        if (RoleHelper::isAdmin($user)) {
            $rules['is_featured'] = 'boolean';
            $rules['instructor_id'][] = function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }
                $instructor = User::find($value);
                if (! $instructor || ! RoleHelper::isApprovedTeacher($instructor) || ! $instructor->is_active) {
                    $fail('The instructor must be an approved active teacher.');
                }
            };
        } else {
            $rules['is_featured'] = 'sometimes|boolean';
        }

        return array_merge($rules, app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 65535, ! $partial, ['title']));
    }
}
