<?php

namespace App\Support;

use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class QuizQuestionPresenter
{
    private const STUDENT_SETTINGS = ['section', 'pool_group', 'negative_points', 'categories'];

    /**
     * Sanitize questions for student take view (hide correct answers).
     */
    public function forStudent($questions): array
    {
        return $questions->map(function (QuizQuestion $question) {
            $options = $question->options->values();
            $isOrdering = $question->type === 'ordering';
            $isMatching = in_array($question->type, ['matching', 'drag_drop'], true);
            $matchTargets = $isMatching ? $this->matchTargets($question, $options) : [];

            if ($isOrdering) {
                $options = $this->shuffledAwayFrom($options);
            } elseif (in_array($question->type, ['fill_blank', 'essay'], true)) {
                // Correct options on a fill_blank question are accepted answers.
                $options = collect();
            }

            $payload = [
                'id' => $question->id,
                'question' => $question->display_question,
                'type' => $question->type,
                'points' => $question->points,
                'order_index' => $question->order_index,
                'media' => $question->media,
                'settings' => is_array($question->settings)
                    ? Arr::only($question->settings, self::STUDENT_SETTINGS)
                    : $question->settings,
                'is_required' => $question->is_required,
                'options' => $options->values()->map(function (QuizOption $option, int $index) use ($isOrdering) {
                    return [
                        'id' => $option->id,
                        'option_text' => $option->display_option_text,
                        'order_index' => $isOrdering ? $index + 1 : $option->order_index,
                        'media' => $option->media,
                    ];
                })->all(),
            ];

            if ($isMatching) {
                $payload['match_targets'] = $matchTargets;
            }

            return $payload;
        })->values()->all();
    }

    /**
     * @return list<string>
     */
    private function matchTargets(QuizQuestion $question, Collection $options): array
    {
        $categories = $question->settings['categories'] ?? [];

        return $options->pluck('explanation')
            ->merge(is_array($categories) ? $categories : [])
            ->filter(fn ($target) => is_string($target) && trim($target) !== '')
            ->unique()
            ->shuffle()
            ->values()
            ->all();
    }

    private function shuffledAwayFrom(Collection $options): Collection
    {
        if ($options->count() < 2) {
            return $options;
        }

        $shuffled = $options->shuffle()->values();
        if ($shuffled->pluck('id')->all() === $options->pluck('id')->all()) {
            return $shuffled->slice(1)->push($shuffled->first())->values();
        }

        return $shuffled;
    }
}
