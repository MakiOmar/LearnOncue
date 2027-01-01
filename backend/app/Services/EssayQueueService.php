<?php

namespace App\Services;

use App\Models\QuizAttempt;
use App\Models\User;
use App\Support\RoleHelper;

class EssayQueueService
{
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
}
