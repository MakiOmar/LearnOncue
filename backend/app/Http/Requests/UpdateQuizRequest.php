<?php

namespace App\Http\Requests;

use App\Models\Quiz;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz && ($this->user()?->can('update', $quiz) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        $quiz = $this->route('quiz');
        $courseId = $quiz->course_id ?? $quiz->lesson?->course_id;

        return array_merge([
            'title' => 'prohibited',
            'title_ar' => 'prohibited',
            'title_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'type' => 'sometimes|required|in:lesson,course,final_exam,practice,graded,survey,assessment',
            'time_limit_minutes' => 'nullable|integer|min:0',
            'max_attempts' => 'nullable|integer|min:-1',
            'passing_score' => 'nullable|numeric|min:0|max:100',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'show_correct_answers' => 'boolean',
            'show_explanations' => 'boolean',
            'allow_review' => 'boolean',
            'status' => 'sometimes|required|in:draft,published,archived',
            'settings' => 'nullable|array',
            'available_from' => 'nullable|date',
            'available_until' => 'nullable|date|after:available_from',
            'lesson_id' => ['nullable', Rule::exists('lessons', 'id')->where('course_id', $courseId)],
            'school_id' => 'prohibited',
        ], $translations->nestedTranslationRules(['title', 'description'], 65535));
    }
}
