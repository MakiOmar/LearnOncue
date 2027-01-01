<?php

namespace App\Http\Requests;

use App\Models\Quiz;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class StoreQuizQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz && ($this->user()?->can('update', $quiz) ?? false);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'question' => 'prohibited',
            'question_ar' => 'prohibited',
            'question_en' => 'prohibited',
            'type' => 'required|in:multiple_choice,true_false,fill_blank,essay,matching,ordering,drag_drop',
            'points' => 'required|numeric|min:0|max:1000',
            'explanation' => 'prohibited',
            'explanation_ar' => 'prohibited',
            'explanation_en' => 'prohibited',
            'order_index' => 'required|integer|min:1',
            'settings' => 'nullable|array',
            'media' => 'nullable|array',
            'is_required' => 'boolean',
            'options' => 'nullable|array',
            'options.*' => 'array',
            'options.*.id' => 'nullable|integer',
            'options.*.is_correct' => 'sometimes|boolean',
            'options.*.order_index' => 'sometimes|integer|min:1',
            'options.*.translations' => 'nullable|array',
        ], $translations->nestedTranslationRules(['question', 'explanation'], 2000, true, ['question']));
    }
}
