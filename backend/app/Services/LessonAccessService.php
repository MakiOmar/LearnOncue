<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use App\Support\RoleHelper;

class LessonAccessService
{
    public function __construct(
        private EnrollmentService $enrollments,
        private StudentCatalogService $catalog,
        private AcademicYearService $years,
    ) {
    }

    public function canManageCourse(?User $user, ?Course $course): bool
    {
        if ($course === null || $user === null) {
            return false;
        }

        return RoleHelper::isAdmin($user) || RoleHelper::ownsCourse($user, $course->instructor_id);
    }

    public function studentCourseVisible(?User $user, ?Course $course): bool
    {
        if ($course === null) {
            return false;
        }

        if ($this->canManageCourse($user, $course)) {
            return true;
        }

        if (! RoleHelper::isStudent($user)) {
            return $course->status === 'published';
        }

        if ($this->years->current() === null) {
            return false;
        }

        return $course->status === 'published'
            && $course->published_at
            && $course->published_at->lte(now())
            && $this->catalog->studentMatchesCourse($user, $course);
    }

    public function canReadLesson(?User $user, Lesson $lesson): bool
    {
        $lesson->loadMissing('course');
        $course = $lesson->course;

        if ($this->canManageCourse($user, $course)) {
            return true;
        }

        if ($user && RoleHelper::isStudent($user) && ! $this->studentCourseVisible($user, $course)) {
            return false;
        }

        if ($lesson->is_preview || $lesson->is_free) {
            return true;
        }

        return $user !== null && $course !== null && $this->enrollments->hasCurrentYearAccess($user, $course);
    }

    public function canReadQuiz(?User $user, Quiz $quiz): bool
    {
        $quiz->loadMissing(['course', 'lesson.course', 'lesson']);
        $course = $quiz->course ?: $quiz->lesson?->course;

        if ($this->canManageCourse($user, $course)) {
            return true;
        }

        if ($user && RoleHelper::isStudent($user) && ! $this->studentCourseVisible($user, $course)) {
            return false;
        }

        if ($quiz->lesson && ($quiz->lesson->is_preview || $quiz->lesson->is_free)) {
            return true;
        }

        return $user !== null && $course !== null && $this->enrollments->hasCurrentYearAccess($user, $course);
    }

    public function isEnrolled(?User $user, ?Course $course): bool
    {
        if ($user === null || $course === null) {
            return false;
        }

        if (RoleHelper::isStudent($user) && ! $this->catalog->studentMatchesCourse($user, $course)) {
            return false;
        }

        return $this->enrollments->hasCurrentYearAccess($user, $course);
    }
}
