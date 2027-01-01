<?php

namespace App\Support;

use App\Models\QuizQuestion;

class QuizQuestionPresenter
{
    /**
     * Sanitize questions for student take view (hide correct answers).
     */
    public function forStudent($questions): array
    {
        return $questions->map(function (QuizQuestion $question) {
            return [
                'id' => $question->id,
                'question' => $question->display_question,
                'type' => $question->type,
                'points' => $question->points,
                'order_index' => $question->order_index,
                'media' => $question->media,
                'settings' => $question->settings,
                'is_required' => $question->is_required,
                'options' => $question->options->map(function ($option) {
                    return [
                        'id' => $option->id,
                        'option_text' => $option->display_option_text ?? $option->option_text,
                        'order_index' => $option->order_index,
                        'media' => $option->media,
                    ];
                })->values(),
            ];
        })->values()->all();
    }
}
