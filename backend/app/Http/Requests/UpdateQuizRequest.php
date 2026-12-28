<?php

namespace App\Http\Requests;

use App\Models\Quiz;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz && ($this->user()?->can('update', $quiz) ?? false);
    }

    public function rules(): array
    {
        return array_merge([
            'title' => 'sometimes|required|string|max:255',
            'title_ar' => 'nullable|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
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
            'lesson_id' => 'nullable|exists:lessons,id',
            'school_id' => 'prohibited',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 65535));
    }
}
