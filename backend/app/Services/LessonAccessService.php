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
        $lesson->loadMissing('course.instructor');

        if ($this->canManageCourse($user, $lesson->course)) {
            return true;
        }

        if (! $lesson->isPublished() || ! $lesson->course?->isPublished()) {
            return false;
        }

        if ($user !== null && $this->isEnrolled($user, $lesson->course)) {
            return true;
        }

        if (! $lesson->course->isPubliclyListed()) {
            return false;
        }

        // is_free is a retired duplicate of this flag and grants nothing.
        return (bool) $lesson->is_preview;
    }

    /**
     * Whether the viewer may open every published lesson of the course.
     */
    public function hasFullAccess(?User $user, Course $course): bool
    {
        if ($this->canManageCourse($user, $course)) {
            return true;
        }

        return $user !== null && $course->isPublished() && $this->isEnrolled($user, $course);
    }

    public function canReadQuiz(?User $user, Quiz $quiz): bool
    {
        $quiz->loadMissing(['course.instructor', 'lesson.course.instructor']);

        if ($quiz->lesson) {
            if (! $this->canReadLesson($user, $quiz->lesson)) {
                return false;
            }

            return $this->canManageCourse($user, $quiz->lesson->course) || $quiz->isPublished();
        }

        $course = $quiz->course;
        if (! $course) {
            return false;
        }

        if ($this->canManageCourse($user, $course)) {
            return true;
        }

        if (! $quiz->isPublished() || ! $course->isPublished()) {
            return false;
        }

        if ($user !== null && $this->isEnrolled($user, $course)) {
            return true;
        }

        return false;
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
