<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonAccessService;

class LessonPolicy
{
    public function view(?User $user, Lesson $lesson): bool
    {
        return app(LessonAccessService::class)->canReadLesson($user, $lesson);
    }

    public function create(User $user, Course $course): bool
    {
        return app(LessonAccessService::class)->canManageCourse($user, $course);
    }

    public function update(User $user, Lesson $lesson): bool
    {
        $lesson->loadMissing('course');

        return app(LessonAccessService::class)->canManageCourse($user, $lesson->course);
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return $this->update($user, $lesson);
    }
}
