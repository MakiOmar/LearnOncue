<?php

namespace App\Http\Requests;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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

    public function rules(TranslationWriteService $translations): array
    {
        $course = $this->route('course');
        $courseId = $course instanceof Course ? $course->id : $this->input('course_id');
        $lessonRule = Rule::exists('lessons', 'id');
        if (is_scalar($courseId) && ! empty($courseId)) {
            $lessonRule->where('course_id', $courseId);
        }

        return array_merge([
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'course_id' => 'nullable|exists:courses,id',
            'lesson_id' => ['nullable', $lessonRule],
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
        ], $translations->nestedTranslationRules(['title', 'description'], 65535, true, ['title']));
    }
}
