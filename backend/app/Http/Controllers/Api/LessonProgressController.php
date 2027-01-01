<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Services\EnrollmentService;
use App\Services\LessonAccessService;
use App\Services\LessonProgressService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LessonProgressController extends Controller
{
    use ApiResponse;

    public function __construct(private EnrollmentService $enrollments)
    {
    }

    /**
     * Get lesson progress for a user.
     */
    public function progress(Request $request, Lesson $lesson)
    {
        $userId = $request->user()->id;
        $progress = $lesson->getProgressForUser($userId);

        return $this->successResponse($progress, api_message('lesson_progress_retrieved_successfully'));
    }

    /**
     * Update lesson progress for a user.
     */
    public function updateProgress(Request $request, Lesson $lesson)
    {
        $validated = $request->validate([
            'progress_percentage' => 'required|numeric|min:0|max:100',
            'time_spent' => 'nullable|integer|min:0',
            'watch_time' => 'nullable|integer|min:0',
        ]);

        $userId = $request->user()->id;
        $lesson->loadMissing('course');
        if (! app(LessonAccessService::class)->isEnrolled($request->user(), $lesson->course)
            && ! app(LessonAccessService::class)->canManageCourse($request->user(), $lesson->course)) {
            return $this->errorResponse(api_message('user_is_not_enrolled_in_this_course'), 403);
        }

        DB::beginTransaction();
        try {
            $progressService = app(LessonProgressService::class);
            $progress = $progressService->record(
                $lesson,
                $userId,
                (float) $validated['progress_percentage'],
                (int) ($validated['time_spent'] ?? 0),
                (int) ($validated['watch_time'] ?? 0)
            );
            $enrollment = $progressService->enrollmentFor($lesson, $userId);

            DB::commit();
            return $this->successResponse([
                'progress' => $progress,
                'enrollment' => $enrollment?->fresh(),
            ], api_message('lesson_progress_updated_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_update_lesson_progress'), 500);
        }
    }

    /**
     * Mark lesson as completed for a user.
     */
    public function complete(Request $request, Lesson $lesson)
    {
        $userId = $request->user()->id;
        $lesson->loadMissing('course');
        if (! app(LessonAccessService::class)->isEnrolled($request->user(), $lesson->course)
            && ! app(LessonAccessService::class)->canManageCourse($request->user(), $lesson->course)) {
            return $this->errorResponse(api_message('user_is_not_enrolled_in_this_course'), 403);
        }

        DB::beginTransaction();
        try {
            $progressService = app(LessonProgressService::class);
            $progress = $progressService->complete($lesson, $userId);
            $enrollment = $progressService->enrollmentFor($lesson, $userId);

            DB::commit();
            return $this->successResponse([
                'progress' => $progress,
                'enrollment' => $enrollment?->fresh(),
            ], api_message('lesson_marked_as_completed_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_complete_lesson'), 500);
        }
    }

    /**
     * Force complete lesson for user (Admin only).
     */
    public function forceComplete(Request $request, Lesson $lesson)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $userId = $validated['user_id'];

        $lesson->loadMissing('course');

        DB::beginTransaction();
        try {
            $lesson->markAsCompleted($userId);
            if ($lesson->course) {
                $this->enrollments->refreshCourseStats($lesson->course);
            }

            DB::commit();
            return $this->successResponse(null, api_message('lesson_force_completed_for_user_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_force_complete_lesson'), 500);
        }
    }
}
