<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Lesson;
use App\Models\User;
use App\Traits\ApiResponse;

class PublicCatalogController extends Controller
{
    use ApiResponse;

    public function home()
    {
        $publishedCourseIds = Course::query()->where('status', 'published')->pluck('id');

        return $this->successResponse([
            'teachers' => User::query()
                ->where('role', 'teacher')
                ->where('approval_status', 'approved')
                ->where('is_active', true)
                ->count(),
            'courses' => $publishedCourseIds->count(),
            'lessons' => Lesson::query()
                ->whereIn('course_id', $publishedCourseIds)
                ->where(function ($query) {
                    $query->where('status', 'published')->orWhere('is_published', true);
                })
                ->count(),
            'students' => CourseEnrollment::query()
                ->whereIn('course_id', $publishedCourseIds)
                ->where('status', 'active')
                ->distinct()
                ->count('user_id'),
        ], 'Home statistics retrieved successfully');
    }

    public function teachers()
    {
        $teachers = User::query()
            ->where('role', 'teacher')
            ->where('approval_status', 'approved')
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(48)
            ->get(['id', 'name', 'profile_image']);

        $courseCounts = Course::query()
            ->where('status', 'published')
            ->whereIn('instructor_id', $teachers->pluck('id'))
            ->selectRaw('instructor_id, COUNT(*) as courses_count')
            ->groupBy('instructor_id')
            ->pluck('courses_count', 'instructor_id');

        $publishedCourseIds = Course::query()
            ->where('status', 'published')
            ->whereIn('instructor_id', $teachers->pluck('id'))
            ->pluck('id', 'id');

        $studentCounts = CourseEnrollment::query()
            ->whereIn('course_enrollments.course_id', $publishedCourseIds->keys())
            ->where('course_enrollments.status', 'active')
            ->join('courses', 'courses.id', '=', 'course_enrollments.course_id')
            ->selectRaw('courses.instructor_id, COUNT(DISTINCT course_enrollments.user_id) as students_count')
            ->groupBy('courses.instructor_id')
            ->pluck('students_count', 'instructor_id');

        $payload = $teachers->map(fn (User $teacher) => [
            'id' => $teacher->id,
            'name' => $teacher->name,
            'profile_image' => $teacher->profile_image,
            'courses_count' => (int) ($courseCounts[$teacher->id] ?? 0),
            'students_count' => (int) ($studentCounts[$teacher->id] ?? 0),
        ])->values();

        return $this->successResponse($payload, 'Teachers retrieved successfully');
    }
}
