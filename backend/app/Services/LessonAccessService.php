<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use App\Support\RoleHelper;

class LessonAccessService
{
    public function canReadLesson(?User $user, Lesson $lesson): bool
    {
        $lesson->loadMissing('course');

        if ($this->canManageCourse($user, $lesson->course)) {
            return true;
        }

        if ($lesson->is_preview || $lesson->is_free) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $this->isEnrolled($user, $lesson->course);
    }

    public function canReadQuiz(?User $user, Quiz $quiz): bool
    {
        $quiz->loadMissing(['course', 'lesson.course']);

        if ($quiz->lesson) {
            return $this->canReadLesson($user, $quiz->lesson);
        }

        $course = $quiz->course;
        if (! $course) {
            return false;
        }

        if ($this->canManageCourse($user, $course)) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $this->isEnrolled($user, $course);
    }

    public function canManageCourse(?User $user, ?Course $course): bool
    {
        if ($user === null || $course === null) {
            return false;
        }

        if (RoleHelper::isAdmin($user)) {
            return true;
        }

        return RoleHelper::isTeacher($user) && RoleHelper::ownsCourse($user, $course->instructor_id);
    }

    public function isEnrolled(User $user, ?Course $course): bool
    {
        if ($course === null) {
            return false;
        }

        return $course->enrollments()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }
}
