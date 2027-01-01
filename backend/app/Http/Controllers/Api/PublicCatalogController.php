<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use App\Services\AcademicYearService;
use App\Services\PublicHomepageService;
use App\Traits\ApiResponse;

class PublicCatalogController extends Controller
{
    use ApiResponse;

    public function __construct(
        private PublicHomepageService $homepage,
        private AcademicYearService $years,
    ) {
    }

    public function home()
    {
        return $this->successResponse(
            $this->homepage->payload(), api_message('home_statistics_retrieved_successfully'),
        );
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
            ->publiclyListed()
            ->whereIn('instructor_id', $teachers->pluck('id'))
            ->selectRaw('instructor_id, COUNT(*) as courses_count')
            ->groupBy('instructor_id')
            ->pluck('courses_count', 'instructor_id');

        $publishedCourseIds = Course::query()
            ->publiclyListed()
            ->whereIn('instructor_id', $teachers->pluck('id'))
            ->pluck('id', 'id');

        $year = $this->years->current();
        $studentCounts = CourseEnrollment::query()
            ->whereIn('course_enrollments.course_id', $publishedCourseIds->keys())
            ->whereIn('course_enrollments.status', ['active', 'completed'])
            ->when($year, fn ($query) => $query->where('course_enrollments.academic_year', $year))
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

        return $this->successResponse($payload, api_message('teachers_retrieved_successfully'));
    }
}
