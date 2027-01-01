<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CourseResource;
use App\Models\Course;
use App\Services\EnrollmentService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CourseForceActionController extends Controller
{
    use ApiResponse;

    public function __construct(private EnrollmentService $enrollments)
    {
    }

    /**
     * Force enroll user in course (Admin only).
     */
    public function forceEnroll(Request $request, Course $course)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'status' => 'nullable|in:active,completed,suspended,cancelled',
        ]);

        $userId = $validated['user_id'];
        $student = \App\Models\User::findOrFail($userId);

        if ($this->enrollments->isEnrolledById((int) $userId, $course)) {
            return $this->errorResponse(api_message('user_is_already_enrolled_in_this_course'), 400);
        }

        try {
            $enrollment = $this->enrollments->grantCurrentYear(
                $student,
                $course,
                $validated['status'] ?? 'active'
            );

            return $this->successResponse($enrollment, api_message('user_force_enrolled_successfully'), 201);
        } catch (\Exception $e) {
            report($e);
            return $this->errorResponse(api_message('failed_to_force_enroll_user'), 500);
        }
    }

    /**
     * Force publish course (Admin only).
     */
    public function forcePublish(Course $course)
    {
        DB::beginTransaction();
        try {
            $course->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

            DB::commit();
            return $this->successResponse(CourseResource::payload($course), api_message('course_force_published_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_force_publish_course'), 500);
        }
    }

    /**
     * Force feature course (Admin only).
     */
    public function forceFeature(Request $request, Course $course)
    {
        $validated = $request->validate([
            'is_featured' => 'required|boolean',
        ]);

        DB::beginTransaction();
        try {
            $course->update([
                'is_featured' => $validated['is_featured'],
            ]);

            DB::commit();
            return $this->successResponse(CourseResource::payload($course), api_message('course_featured_status_updated_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_update_featured_status'), 500);
        }
    }
}
