<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Services\TranslationWriteService;
use App\Support\CourseRules;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Course::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! \App\Support\RoleHelper::isAdmin($this->user())) {
            $this->replace($this->except(['is_featured', 'instructor_id']));
        }
    }

    public function rules(TranslationWriteService $translations): array
    {
        return CourseRules::rules(false, null, $this->user(), $this->input('school_type_id'), $translations);
    }
}
