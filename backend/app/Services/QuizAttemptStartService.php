<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QuizAttemptStartService
{
    // Covers network delay and the client's automatic submit at the deadline.
    private const SUBMIT_GRACE_SECONDS = 30;

    public function __construct(private LessonAccessService $access, private QuizGradingService $grading)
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

        if (! $quiz->is_available) {
            return ['message' => api_message('quiz_is_not_available'), 'status' => 403];
        }

        if (! $this->access->canReadQuiz($user, $quiz)) {
            return ['message' => api_message('access_denied_to_this_quiz'), 'status' => 403];
        }

        return DB::transaction(function () use ($quiz, $user) {
            // Lock a row that always exists so concurrent starts by one student run in turn.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $existing = QuizAttempt::query()
                ->where('quiz_id', $quiz->id)
                ->where('user_id', $user->id)
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($this->remainingSeconds($quiz, $existing) === 0) {
                    $this->closeExpired($quiz, $existing);

                    // Starting another attempt here would spend it without the student asking.
                    return ['message' => api_message('quiz_attempt_expired'), 'status' => 409];
                }

                return [
                    'attempt' => $this->withRemainingTime($quiz, $existing),
                    'created' => false,
                    'message' => api_message('resuming_existing_quiz_attempt'),
                    'status' => 200,
                ];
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
                'attempt' => $this->withRemainingTime($quiz, $attempt),
                'created' => true,
                'message' => api_message('quiz_attempt_started_successfully'),
                'status' => 201,
            ];
        });
    }

    private function canStartNewAttempt(Quiz $quiz, int $userId): bool
    {
        $attempts = $quiz->getUserAttempts($userId);

        if ($attempts->where('status', 'in_progress')->count() > 0) {
            return false;
        }

        if ($quiz->max_attempts <= 0) {
            return true;
        }

        return $attempts->whereIn('status', ['completed', 'timeout', 'abandoned'])->count() < $quiz->max_attempts;
    }

    public function isPastDeadline(Quiz $quiz, QuizAttempt $attempt): bool
    {
        return $quiz->time_limit_minutes
            && $attempt->started_at
            && $attempt->started_at->diffInSeconds(now()) > $quiz->time_limit_minutes * 60 + self::SUBMIT_GRACE_SECONDS;
    }

    /**
     * Grade whatever was autosaved before the deadline, or mark the attempt timed out.
     */
    public function closeExpired(Quiz $quiz, QuizAttempt $attempt): void
    {
        $answers = array_intersect_key($attempt->answers ?? [], array_flip($quiz->questions()->pluck('id')->all()));
        if ($answers === []) {
            $attempt->timeout();
        } else {
            $this->grading->completeAttempt($attempt, $answers, $this->grading->gradeAttempt($quiz, $answers));
        }

        $attempt->update(['time_taken_seconds' => $quiz->time_limit_minutes * 60]);
    }

    private function remainingSeconds(Quiz $quiz, QuizAttempt $attempt): ?int
    {
        if (! $quiz->time_limit_minutes || ! $attempt->started_at) {
            return null;
        }

        return max(0, (int) ceil($quiz->time_limit_minutes * 60 - $attempt->started_at->diffInSeconds(now())));
    }

    private function withRemainingTime(Quiz $quiz, QuizAttempt $attempt): QuizAttempt
    {
        return $attempt->setAttribute('remaining_seconds', $this->remainingSeconds($quiz, $attempt));
    }
}
