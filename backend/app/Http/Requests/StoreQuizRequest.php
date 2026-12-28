<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $course = $this->route('course');
        if (! $course instanceof Course) {
            $course = $this->filled('course_id') ? Course::find($this->input('course_id')) : null;
        }
        if (! $course && $this->filled('lesson_id')) {
            $course = Lesson::find($this->input('lesson_id'))?->course;
        }

        return $this->user()?->can('create', [Quiz::class, $course]) ?? false;
    }

    public function rules(): array
    {
        return array_merge([
            'title' => 'required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'course_id' => 'nullable|exists:courses,id',
            'lesson_id' => 'nullable|exists:lessons,id',
            'type' => 'required|in:lesson,course,final_exam,practice,graded,survey,assessment',
            'time_limit_minutes' => 'nullable|integer|min:0',
            'max_attempts' => 'nullable|integer|min:-1',
            'passing_score' => 'nullable|numeric|min:0|max:100',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_correct_answers' => 'boolean',
            'show_explanations' => 'boolean',
            'allow_review' => 'boolean',
            'settings' => 'nullable|array',
            'available_from' => 'nullable|date',
            'available_until' => 'nullable|date|after:available_from',
            'school_id' => 'prohibited',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 65535));
    }
}
