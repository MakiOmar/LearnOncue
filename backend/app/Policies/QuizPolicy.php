<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\User;
use App\Services\LessonAccessService;

class QuizPolicy
{
    public function view(?User $user, Quiz $quiz): bool
    {
        return app(LessonAccessService::class)->canReadQuiz($user, $quiz);
    }

    public function create(User $user, ?Course $course): bool
    {
        return app(LessonAccessService::class)->canManageCourse($user, $course);
    }

    public function update(User $user, Quiz $quiz): bool
    {
        $quiz->loadMissing(['course', 'lesson.course']);
        $course = $quiz->course ?? $quiz->lesson?->course;

        return app(LessonAccessService::class)->canManageCourse($user, $course);
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $this->update($user, $quiz);
    }
}
