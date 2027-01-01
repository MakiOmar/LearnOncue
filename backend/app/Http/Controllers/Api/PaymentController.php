<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoursePurchase;
use App\Services\AcademicYearService;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AcademicYearService $years,
        private TranslationApiHelper $translationApi,
    ) {
    }

    /**
     * Get user's purchase history.
     */
    public function purchaseHistory(Request $request)
    {
        $user = $request->user();
        
        $purchases = CoursePurchase::where('user_id', $user->id)
            ->with(['course:id,title,slug', 'lesson:id,title'])
            ->orderBy('purchased_at', 'desc')
            ->paginate(Pagination::perPage($request));
        $this->translationApi->presentNestedLoaded($purchases, $request, false);

        $courseIds = $purchases->getCollection()->pluck('course_id')->filter()->unique();
        $year = $this->years->current();
        $enrollments = \App\Models\CourseEnrollment::query()
            ->where('user_id', $user->id)
            ->whereIn('course_id', $courseIds)
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->get()
            ->keyBy('course_id');
        $startedCourseIds = \App\Models\LessonProgress::query()
            ->where('user_id', $user->id)
            ->whereHas('lesson', fn ($query) => $query->whereIn('course_id', $courseIds))
            ->with('lesson:id,course_id')
            ->get()
            ->pluck('lesson.course_id')
            ->unique();

        $purchases->setCollection($purchases->getCollection()->map(function ($purchase) use ($enrollments, $startedCourseIds) {
            $enrollment = $enrollments->get($purchase->course_id);
            $purchase->setAttribute(
                'payment_approved_unopened',
                $purchase->payment_status === 'completed'
                    && $enrollment
                    && $enrollment->last_accessed_at === null
                    && ! $startedCourseIds->contains($purchase->course_id)
            );

            return $purchase;
        }));

        return $this->successResponse($purchases, api_message('purchase_history_retrieved_successfully'));
    }
}
