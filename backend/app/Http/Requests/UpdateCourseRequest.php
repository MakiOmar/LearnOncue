<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Services\TranslationWriteService;
use App\Support\CourseRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');

        return $course instanceof Course && ($this->user()?->can('update', $course) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (! \App\Support\RoleHelper::isAdmin($this->user())) {
            $this->replace($this->except(['is_featured', 'instructor_id']));
        }
    }

    public function rules(TranslationWriteService $translations): array
    {
        $course = $this->route('course');

        return CourseRules::rules(
            true,
            $course instanceof Course ? $course : null,
            $this->user(),
            $this->input('school_type_id') ?: ($course instanceof Course ? $course->school_type_id : null),
            $translations
        );
    }
}
