<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;

class QuizGradingService
{
    /**
     * Calculate score and build per-question results for an attempt.
     */
    public function gradeAttempt(Quiz $quiz, array $answers): array
    {
        $quiz->load('questions.options');

        $totalPoints = 0;
        $earnedPoints = 0;
        $correctAnswers = 0;
        $results = [];

        foreach ($quiz->questions as $question) {
            $totalPoints += (float) $question->points;
            $userAnswer = $answers[$question->id] ?? null;

            if ($userAnswer !== null && ! $question->validateAnswer($userAnswer)) {
                $userAnswer = null;
            }

            $questionScore = $userAnswer !== null ? $question->calculateScore($userAnswer) : 0;

            $negativePoints = (float) ($question->settings['negative_points'] ?? 0);
            if (
                $negativePoints > 0
                && $userAnswer !== null
                && $question->type !== 'essay'
                && $questionScore <= 0
            ) {
                $questionScore = -$negativePoints;
            }

            $earnedPoints += $questionScore;

            if ($questionScore >= (float) $question->points && $question->type !== 'essay') {
                $correctAnswers++;
            }

            $results[$question->id] = [
                'user_answer' => $userAnswer,
                'is_correct' => $question->type === 'essay' ? null : $questionScore >= (float) $question->points,
                'points_earned' => $questionScore,
                'max_points' => (float) $question->points,
                'explanation' => $question->display_explanation,
                'needs_review' => $question->type === 'essay',
                'section' => $question->settings['section'] ?? null,
            ];
        }

        $percentage = $totalPoints > 0 ? round((max(0, $earnedPoints) / $totalPoints) * 100, 2) : 0;
        $passed = $percentage >= (float) $quiz->passing_score;

        return [
            'earned_points' => round(max(0, $earnedPoints), 2),
            'total_points' => round($totalPoints, 2),
            'percentage' => $percentage,
            'correct_answers' => $correctAnswers,
            'total_questions' => $quiz->questions->count(),
            'passed' => $passed,
            'results' => $results,
        ];
    }

    /**
     * Remove per-question details the quiz settings keep from students.
     */
    public function visibleResults(Quiz $quiz, array $results): array
    {
        $hidden = [];
        if (! $quiz->allow_review || ! $quiz->show_correct_answers) {
            $hidden = ['is_correct', 'points_earned', 'explanation'];
        } elseif (! $quiz->show_explanations) {
            $hidden = ['explanation'];
        }

        if ($hidden === []) {
            return $results;
        }

        $hidden = array_flip($hidden);

        return array_map(fn ($result) => is_array($result) ? array_diff_key($result, $hidden) : $result, $results);
    }

    public function forStudent(Quiz $quiz, QuizAttempt $attempt): QuizAttempt
    {
        if (is_array($attempt->results)) {
            $attempt->setAttribute('results', $this->visibleResults($quiz, $attempt->results));
            $attempt->syncOriginalAttribute('results');
        }

        return $attempt;
    }

    /**
     * Persist graded scores on the attempt record.
     */
    public function completeAttempt(QuizAttempt $attempt, array $answers, array $gradeData): QuizAttempt
    {
        $attempt->update([
            'status' => 'completed',
            'completed_at' => now(),
            'answers' => $answers,
            'results' => $gradeData['results'],
            'score' => $gradeData['earned_points'],
            'percentage' => $gradeData['percentage'],
            'correct_answers' => $gradeData['correct_answers'],
            'total_questions' => $gradeData['total_questions'],
            'time_taken_seconds' => $attempt->started_at
                ? (int) $attempt->started_at->diffInSeconds(now())
                : 0,
        ]);

        return $attempt->fresh();
    }
}
