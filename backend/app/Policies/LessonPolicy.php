<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonAccessService;

class LessonPolicy
{
    public function __construct(private LessonAccessService $access)
    {
    }

    public function view(?User $user, Lesson $lesson): bool
    {
        return $this->access->canReadLesson($user, $lesson);
    }

    public function create(User $user, Course $course): bool
    {
        return $this->access->canManageCourse($user, $course);
    }

    public function update(User $user, Lesson $lesson): bool
    {
        $lesson->loadMissing('course');

        return $this->access->canManageCourse($user, $lesson->course);
    }

    public function delete(User $user, Lesson $lesson): bool
    {
        return $this->update($user, $lesson);
    }
}
