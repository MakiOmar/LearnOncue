<?php

namespace App\Http\Requests;

use App\Models\QuizQuestion;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuizQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $question = $this->route('question');
        if (! $question instanceof QuizQuestion) {
            return false;
        }

        $question->loadMissing('quiz');

        return $question->quiz !== null && ($this->user()?->can('update', $question->quiz) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'question' => 'prohibited',
            'question_ar' => 'prohibited',
            'question_en' => 'prohibited',
            'type' => 'sometimes|in:multiple_choice,true_false,fill_blank,essay,matching,ordering,drag_drop',
            'points' => 'sometimes|numeric|min:0|max:1000',
            'explanation' => 'prohibited',
            'explanation_ar' => 'prohibited',
            'explanation_en' => 'prohibited',
            'order_index' => 'sometimes|integer|min:1',
            'settings' => 'nullable|array',
            'media' => 'nullable|array',
            'is_required' => 'boolean',
            'options' => 'nullable|array',
            'options.*' => 'array',
            'options.*.id' => 'nullable|integer',
            'options.*.is_correct' => 'sometimes|boolean',
            'options.*.order_index' => 'sometimes|integer|min:1',
            'options.*.translations' => 'nullable|array',
        ], $translations->nestedTranslationRules(['question', 'explanation'], 2000));
    }
}
