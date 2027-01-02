<?php

namespace App\Http\Requests;

use App\Models\Quiz;
use App\Services\QuizAttemptLimitService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateQuizAttemptAllowanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quiz = $this->route('quiz');

        return $quiz instanceof Quiz && ($this->user()?->can('manageAttemptAllowances', $quiz) ?? false);
    }

    public function rules(): array
    {
        return [
            'extra_attempts' => 'required|integer|min:0|max:'.QuizAttemptLimitService::MAX_EXTRA_ATTEMPTS,
        ];
    }
}
