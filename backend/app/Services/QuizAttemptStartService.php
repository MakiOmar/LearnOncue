<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QuizAttemptStartService
{
    public function __construct(private LessonAccessService $access)
    {
    }

    /**
     * @return array{attempt?: QuizAttempt, created?: bool, message?: string, status?: int}
     */
    public function start(Quiz $quiz, User $user): array
    {
        if (! $quiz->isPublished()) {
            return ['message' => api_message('quiz_not_found'), 'status' => 404];
        }

        if ($quiz->status !== 'published') {
            return ['message' => api_message('quiz_is_not_published'), 'status' => 403];
        }

        if (! $quiz->is_available) {
            return ['message' => api_message('quiz_is_not_available'), 'status' => 403];
        }

        if (! $this->access->canReadQuiz($user, $quiz)) {
            return ['message' => api_message('access_denied_to_this_quiz'), 'status' => 403];
        }

        return DB::transaction(function () use ($quiz, $user) {
            $existing = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $timedOut = $quiz->time_limit_minutes
                    && $existing->started_at
                    && $existing->started_at->diffInMinutes(now()) > $quiz->time_limit_minutes;
                if (! $timedOut) {
                    return [
                        'attempt' => $existing,
                        'created' => false,
                        'message' => api_message('resuming_existing_quiz_attempt'),
                        'status' => 200,
                    ];
                }
                $existing->timeout();
            }

            if (! $this->canStartNewAttempt($quiz, $user->id)) {
                return ['message' => api_message('user_cannot_attempt_this_quiz'), 'status' => 403];
            }

            $attemptNumber = ($quiz->attempts()->where('user_id', $user->id)->max('attempt_number') ?? 0) + 1;

            $attempt = QuizAttempt::create([
                'user_id' => $user->id,
                'quiz_id' => $quiz->id,
                'attempt_number' => $attemptNumber,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            $attempt->start();

            return [
                'attempt' => $attempt,
                'created' => true,
                'message' => api_message('quiz_attempt_started_successfully'),
                'status' => 201,
            ];
        });
    }

    private function canStartNewAttempt(Quiz $quiz, int $userId): bool
    {
        if (! $quiz->is_available) {
            return false;
        }

        $attempts = $quiz->getUserAttempts($userId);

        if ($attempts->where('status', 'in_progress')->count() > 0) {
            return false;
        }

        if ($quiz->max_attempts <= 0) {
            return true;
        }

        return $attempts->where('status', 'completed')->count() < $quiz->max_attempts;
    }
}
