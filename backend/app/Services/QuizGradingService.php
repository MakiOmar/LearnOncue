<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Support\RoleHelper;

class QuizGradingService
{
    public function __construct(private LessonAccessService $access)
    {
    }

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
                ? $attempt->started_at->diffInSeconds(now())
                : 0,
        ]);

        return $attempt->fresh();
    }

    /**
     * Sanitize questions for student take view (hide correct answers).
     */
    public function sanitizeQuestionsForStudent($questions): array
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

    /**
     * Check whether user has access to take/review a quiz.
     */
    public function userCanAccessQuiz(Quiz $quiz, ?int $userId): bool
    {
        $user = $userId ? \App\Models\User::find($userId) : null;

        return $this->access->canReadQuiz($user, $quiz);
    }

    /**
     * Check whether user can manage quiz (admin or course instructor).
     */
    public function essayAttempts(?User $user = null)
    {
        $query = QuizAttempt::query()
            ->where('status', 'completed')
            ->whereHas('quiz', fn ($quiz) => $quiz->whereHas('questions', fn ($q) => $q->where('type', 'essay')));

        if ($user && ! RoleHelper::isAdmin($user)) {
            $query->whereHas('quiz', fn ($quiz) => $quiz->where(fn ($q) => $q
                ->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id))
                ->orWhereHas('lesson.course', fn ($c) => $c->where('instructor_id', $user->id))));
        }

        return $query;
    }

    public function whereNeedsReview($query, bool $pending = true)
    {
        // JSON columns render with or without a space after the colon depending on the driver.
        $matches = fn ($q) => $q->where('results', 'like', '%"needs_review":true%')
            ->orWhere('results', 'like', '%"needs_review": true%');

        return $pending ? $query->where($matches) : $query->whereNot($matches);
    }

    public function userCanManageQuiz(Quiz $quiz, int $userId): bool
    {
        $user = \App\Models\User::find($userId);
        if (! $user) {
            return false;
        }

        $quiz->loadMissing(['course', 'lesson.course']);
        $course = $quiz->course ?: $quiz->lesson?->course;

        return $this->access->canManageCourse($user, $course);
    }
}
