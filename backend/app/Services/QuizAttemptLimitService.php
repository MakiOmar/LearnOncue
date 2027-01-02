<?php

namespace App\Services;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAllowance;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class QuizAttemptLimitService
{
    public const MAX_EXTRA_ATTEMPTS = 100;

    private const COUNTED_STATUSES = ['completed', 'timeout', 'abandoned'];

    /**
     * @return int|null Null when the quiz allows unlimited attempts.
     */
    public function remaining(Quiz $quiz, int $userId): ?int
    {
        if ($this->isUnlimited($quiz)) {
            return null;
        }

        return $this->balance($quiz, $this->used($quiz, $userId), $this->extra($quiz, $userId))['remaining_attempts'];
    }

    public function hasAttemptLeft(Quiz $quiz, int $userId): bool
    {
        $remaining = $this->remaining($quiz, $userId);

        return $remaining === null || $remaining > 0;
    }

    /**
     * @return array{unlimited: bool, max_extra_attempts: int, students: LengthAwarePaginator}
     */
    public function listForQuiz(Quiz $quiz, int $perPage): array
    {
        $students = $this->eligibleStudents($quiz)
            ->select(['id', 'name', 'email'])
            ->withCount(['quizAttempts as attempts_used' => fn (Builder $q) => $q
                ->where('quiz_id', $quiz->id)
                ->whereIn('status', self::COUNTED_STATUSES)])
            ->with(['quizAttemptAllowances' => fn ($q) => $q->where('quiz_id', $quiz->id)->with('granter:id,name')])
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($perPage);

        $students->through(fn (User $student) => $this->row(
            $quiz,
            $student,
            (int) $student->attempts_used,
            $student->quizAttemptAllowances->first(),
        ));

        return [
            'unlimited' => $this->isUnlimited($quiz),
            'max_extra_attempts' => self::MAX_EXTRA_ATTEMPTS,
            'students' => $students,
        ];
    }

    /**
     * @return array<string, mixed>|null Null when the user has no attempts or allowance on this quiz.
     */
    public function setAllowance(Quiz $quiz, User $student, int $extra, User $granter): ?array
    {
        if (! $this->eligibleStudents($quiz)->whereKey($student->id)->exists()) {
            return null;
        }

        $allowance = DB::transaction(function () use ($quiz, $student, $extra, $granter) {
            // Same lock as a quiz start, so concurrent writes for one student run in turn.
            User::query()->whereKey($student->id)->lockForUpdate()->first(['id']);

            $allowance = QuizAttemptAllowance::query()->firstOrNew(['quiz_id' => $quiz->id, 'user_id' => $student->id]);
            if (! $allowance->exists || $allowance->extra_attempts !== $extra) {
                $allowance->fill(['extra_attempts' => $extra, 'granted_by' => $granter->id])->save();
            }

            return $allowance->load('granter:id,name');
        });

        return $this->row($quiz, $student, $this->used($quiz, $student->id), $allowance);
    }

    /**
     * @return array{effective_limit: int|null, remaining_attempts: int|null}
     */
    private function balance(Quiz $quiz, int $used, int $extra): array
    {
        if ($this->isUnlimited($quiz)) {
            return ['effective_limit' => null, 'remaining_attempts' => null];
        }

        $limit = (int) $quiz->max_attempts + $extra;

        return ['effective_limit' => $limit, 'remaining_attempts' => max(0, $limit - $used)];
    }

    private function isUnlimited(Quiz $quiz): bool
    {
        return $quiz->max_attempts <= 0;
    }

    private function used(Quiz $quiz, int $userId): int
    {
        return $quiz->attempts()->where('user_id', $userId)->whereIn('status', self::COUNTED_STATUSES)->count();
    }

    private function extra(Quiz $quiz, int $userId): int
    {
        return (int) $quiz->attemptAllowances()->where('user_id', $userId)->value('extra_attempts');
    }

    private function eligibleStudents(Quiz $quiz): Builder
    {
        // An allowance outlives an attempt reset, so it keeps the student listed.
        return User::query()->where(fn (Builder $q) => $q
            ->whereIn('id', QuizAttempt::query()->select('user_id')->where('quiz_id', $quiz->id))
            ->orWhereIn('id', QuizAttemptAllowance::query()->select('user_id')->where('quiz_id', $quiz->id)));
    }

    /**
     * @return array<string, mixed>
     */
    private function row(Quiz $quiz, User $student, int $used, ?QuizAttemptAllowance $allowance): array
    {
        $extra = $allowance?->extra_attempts ?? 0;

        return [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'attempts_used' => $used,
            'extra_attempts' => $extra,
            ...$this->balance($quiz, $used, $extra),
            'granted_by' => $allowance?->granter ? ['id' => $allowance->granter->id, 'name' => $allowance->granter->name] : null,
            'updated_at' => $allowance?->updated_at?->toJSON(),
        ];
    }
}
