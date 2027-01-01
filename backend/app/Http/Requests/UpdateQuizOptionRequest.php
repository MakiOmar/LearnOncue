<?php

namespace App\Http\Requests;

use App\Models\QuizOption;
use App\Services\TranslationWriteService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuizOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $option = QuizOption::query()->with('question.quiz')->find($this->route('optionId'));
        if (! $option?->question?->quiz) {
            return true;
        }

        return $user->can('update', $option->question->quiz);
    }

    public function rules(TranslationWriteService $translations): array
    {
        return array_merge([
            'option_text' => 'prohibited',
            'option_text_ar' => 'prohibited',
            'option_text_en' => 'prohibited',
            'is_correct' => 'required|boolean',
            'order_index' => 'required|integer|min:1',
            'explanation' => 'prohibited',
            'explanation_ar' => 'prohibited',
            'explanation_en' => 'prohibited',
        ], $translations->nestedTranslationRules(['option_text', 'explanation'], 500));
    }
}
