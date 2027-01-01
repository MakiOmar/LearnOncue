<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    public function __construct(private AcademicYearService $years)
    {
    }

    public function currentYearEnrollment(User $user, Course $course): ?CourseEnrollment
    {
        $year = $this->years->current();
        if (! $year) {
            return null;
        }

        return CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('academic_year', $year)
            ->first();
    }

    public function hasCurrentYearAccess(User $user, Course $course): bool
    {
        $enrollment = $this->currentYearEnrollment($user, $course);

        return $enrollment !== null && in_array($enrollment->status, ['active', 'completed'], true);
    }

    public function isEnrolledById(int $userId, Course $course): bool
    {
        $year = $this->years->current();

        return $course->enrollments()
            ->where('user_id', $userId)
            ->when($year, fn ($q) => $q->where('academic_year', $year))
            ->whereIn('status', ['active', 'completed'])
            ->exists();
    }

    public function grantCurrentYear(User $user, Course $course, string $status = 'active'): CourseEnrollment
    {
        $year = $this->years->requireCurrent();

        return DB::transaction(function () use ($user, $course, $status, $year) {
            $enrollment = CourseEnrollment::query()
                ->where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->where('academic_year', $year)
                ->lockForUpdate()
                ->first();

            if ($enrollment) {
                $enrollment->update([
                    'status' => $status,
                    'level_id' => $course->level_id,
                    'enrolled_at' => $enrollment->enrolled_at ?? now(),
                ]);
            } else {
                $enrollment = CourseEnrollment::create([
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                    'academic_year' => $year,
                    'level_id' => $course->level_id,
                    'status' => $status,
                    'enrolled_at' => now(),
                    'total_lessons' => $course->lessons()->count(),
                ]);
            }

            $this->recountStudents($course);

            return $enrollment->fresh();
        });
    }

    public function recountStudents(Course $course): void
    {
        $year = $this->years->current();
        $count = $course->enrollments()
            ->when($year, fn ($q) => $q->where('academic_year', $year))
            ->whereIn('status', ['active', 'completed'])
            ->count();

        $course->update(['students_count' => $count]);
    }

    public function refreshCourseStats(Course $course): void
    {
        $this->recountStudents($course);
        $course->update([
            'lessons_count' => $course->lessons()->count(),
        ]);
    }
}
