<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\AcademicYearService;
use App\Services\EnrollmentService;
use App\Services\LessonAccessService;
use App\Services\StudentCatalogService;
use App\Support\Pagination;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class CourseEnrollmentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private EnrollmentService $enrollments,
        private AcademicYearService $years,
        private StudentCatalogService $catalog,
        private LessonAccessService $access,
    ) {
    }

    /**
     * Enroll user in course.
     */
    public function enroll(Request $request, Course $course)
    {
        $user = $request->user();
        $userId = $user->id;

        if ($course->status !== 'published') {
            return $this->errorResponse(api_message('course_is_not_available_for_enrollment'), 422);
        }

        if ($this->enrollments->isEnrolledById((int) $userId, $course)) {
            return $this->errorResponse(api_message('user_is_already_enrolled_in_this_course'), 400);
        }

        if ($course->pricing_type !== 'free') {
            return $this->errorResponse(api_message('this_course_requires_payment_approval_before_enrollment'), 403);
        }

        if (! $this->canViewCourse($request, $course)) {
            return $this->errorResponse(api_message('course_not_found'), 404);
        }
        if ($this->years->current() === null) {
            return $this->errorResponse(api_message('current_academic_year_is_not_configured'), 422);
        }
        if (RoleHelper::isStudent($user) && ! $this->catalog->studentMatchesCourse($user, $course)) {
            return $this->errorResponse(api_message('course_not_found'), 404);
        }

        try {
            $enrollment = $this->enrollments->grantCurrentYear($user, $course);

            return $this->successResponse($enrollment, api_message('user_enrolled_successfully'), 201);
        } catch (\Exception $e) {
            report($e);
            return $this->errorResponse(api_message('failed_to_enroll_user'), 500);
        }
    }

    /**
     * Get enrolled users for a course.
     */
    public function enrolledUsers(Request $request, Course $course)
    {
        if (! $this->access->canManageCourse($request->user(), $course)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_courses'), 403);
        }

        $enrollments = $course->enrollments()
            ->with(['user:id,name,email,profile_image'])
            ->orderBy('enrolled_at', 'desc')
            ->paginate(Pagination::perPage($request));

        return $this->successResponse($enrollments, api_message('enrolled_users_retrieved_successfully'));
    }

    private function canViewCourse(Request $request, Course $course): bool
    {
        $user = $request->user('sanctum') ?? $request->user();
        if ($this->access->canManageCourse($user, $course)) {
            return true;
        }

        if ($user && $this->access->isEnrolled($user, $course) && $course->isPublished()) {
            return true;
        }

        if (RoleHelper::isStudent($user)) {
            return $this->access->studentCourseVisible($user, $course);
        }

        return $course->isPubliclyListed();
    }
}
