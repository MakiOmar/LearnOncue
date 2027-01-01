<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\Lesson;
use App\Services\AcademicYearService;
use App\Services\EnrollmentService;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private EnrollmentService $enrollments,
        private AcademicYearService $years,
        private TranslationApiHelper $translationApi,
    ) {
    }

    /**
     * Process course purchase with security validation.
     */
    public function purchaseCourse(Request $request, Course $course)
    {
        return $this->errorResponse(api_message('simulated_payment_completion_is_disabled_submit_a_payment_request_instead'), 422);

        $validated = $request->validate([
            'payment_method' => 'required|in:credit_card,paypal,bank_transfer,cash',
            'payment_details' => 'nullable|array',
            'discount_code' => 'nullable|string|max:50',
        ]);

        $user = $request->user();

        // Security check: Prevent duplicate purchases
        $existingPurchase = CoursePurchase::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('payment_status', 'completed')
            ->first();

        if ($existingPurchase) {
            return $this->errorResponse(api_message('you_have_already_purchased_this_course'), 409);
        }

        // Security check: Validate course is purchasable
        if ($course->pricing_type === 'free') {
            return $this->errorResponse(api_message('this_course_is_free_you_can_enroll_directly'), 422);
        }

        // Security check: Validate course is published
        if ($course->status !== 'published') {
            return $this->errorResponse(api_message('course_is_not_available_for_purchase'), 422);
        }

        DB::beginTransaction();
        try {
            // Calculate pricing with discount validation
            $amount = $course->final_price;
            $discountAmount = 0;

            // Validate discount code if provided
            if (isset($validated['discount_code'])) {
                $discount = $this->validateDiscountCode($validated['discount_code'], $course);
                if ($discount) {
                    $discountAmount = $discount['amount'];
                    $amount = max(0, $amount - $discountAmount);
                }
            }

            // Create purchase record
            $purchase = CoursePurchase::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'purchase_type' => 'course',
                'amount' => $course->final_price,
                'discount_amount' => $discountAmount,
                'final_amount' => $amount,
                'currency' => 'USD', // Default currency
                'payment_status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'payment_details' => $validated['payment_details'] ?? [],
                'purchased_at' => now(),
                'metadata' => [
                    'course_title' => $course->title,
                    'discount_code' => $validated['discount_code'] ?? null,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ],
            ]);

            // Process payment (this would integrate with payment gateway)
            $paymentResult = $this->processPayment($purchase, $validated);

            if ($paymentResult['success']) {
                $purchase->markAsCompleted(
                    $paymentResult['transaction_id'],
                    $validated['payment_method'],
                    array_merge($validated['payment_details'] ?? [], $paymentResult)
                );

                // Enroll user in course
                $course->enrollments()->create([
                    'user_id' => $user->id,
                    'academic_year' => $this->years->current(),
                    'status' => 'active',
                    'enrolled_at' => now(),
                ]);

                DB::commit();
                return $this->successResponse([
                    'purchase' => $purchase,
                    'enrollment' => api_message('enrolled_in_course_successfully')
                ], api_message('course_purchased_and_enrollment_completed_successfully'), 201);
            } else {
                $purchase->markAsFailed($paymentResult['error']);
                DB::commit();
                return $this->errorResponse(api_message('payment_failed'), 402);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('purchase_failed'), 500);
        }
    }

    /**
     * Process lesson purchase with security validation.
     */
    public function purchaseLesson(Request $request, Lesson $lesson)
    {
        return $this->errorResponse(api_message('simulated_payment_completion_is_disabled_submit_a_payment_request_instead'), 422);

        $validated = $request->validate([
            'payment_method' => 'required|in:credit_card,paypal,bank_transfer,cash',
            'payment_details' => 'nullable|array',
            'discount_code' => 'nullable|string|max:50',
        ]);

        $user = $request->user();

        // Security check: Prevent duplicate purchases
        $existingPurchase = CoursePurchase::where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->where('payment_status', 'completed')
            ->first();

        if ($existingPurchase) {
            return $this->errorResponse(api_message('you_have_already_purchased_this_lesson'), 409);
        }

        // Security check: Validate lesson is purchasable
        if ($lesson->is_free) {
            return $this->errorResponse(api_message('this_lesson_is_free_you_can_access_it_directly'), 422);
        }

        // Security check: Validate lesson is published
        if ($lesson->status !== 'published') {
            return $this->errorResponse(api_message('lesson_is_not_available_for_purchase'), 422);
        }

        // Security check: Check if user already has access through course enrollment
        if ($this->enrollments->isEnrolledById((int) $user->id, $lesson->course)) {
            return $this->errorResponse(api_message('you_already_have_access_to_this_lesson_through_course_enrollment'), 409);
        }

        DB::beginTransaction();
        try {
            // Calculate pricing
            $amount = $lesson->price;
            $discountAmount = 0;

            // Validate discount code if provided
            if (isset($validated['discount_code'])) {
                $discount = $this->validateDiscountCode($validated['discount_code'], $lesson->course);
                if ($discount) {
                    $discountAmount = $discount['amount'];
                    $amount = max(0, $amount - $discountAmount);
                }
            }

            // Create purchase record
            $purchase = CoursePurchase::create([
                'user_id' => $user->id,
                'lesson_id' => $lesson->id,
                'purchase_type' => 'lesson',
                'amount' => $lesson->price,
                'discount_amount' => $discountAmount,
                'final_amount' => $amount,
                'currency' => 'USD',
                'payment_status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'payment_details' => $validated['payment_details'] ?? [],
                'purchased_at' => now(),
                'metadata' => [
                    'lesson_title' => $lesson->title,
                    'course_title' => $lesson->course->title,
                    'discount_code' => $validated['discount_code'] ?? null,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ],
            ]);

            // Process payment
            $paymentResult = $this->processPayment($purchase, $validated);

            if ($paymentResult['success']) {
                $purchase->markAsCompleted(
                    $paymentResult['transaction_id'],
                    $validated['payment_method'],
                    array_merge($validated['payment_details'] ?? [], $paymentResult)
                );

                DB::commit();
                return $this->successResponse([
                    'purchase' => $purchase,
                ], api_message('lesson_purchased_successfully'), 201);
            } else {
                $purchase->markAsFailed($paymentResult['error']);
                DB::commit();
                return $this->errorResponse(api_message('payment_failed'), 402);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('purchase_failed'), 500);
        }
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

    /**
     * Validate discount code.
     */
    private function validateDiscountCode(string $code, Course $course): ?array
    {
        // This would integrate with a discount codes system
        // For now, return null (no discount)
        return null;
    }

    /**
     * Process payment through payment gateway.
     */
    private function processPayment(CoursePurchase $purchase, array $paymentData): array
    {
        // This would integrate with actual payment gateways like Stripe, PayPal, etc.
        // For now, simulate a successful payment
        
        // Simulate payment processing delay
        usleep(500000); // 0.5 seconds
        
        // Simulate random payment failures (5% chance)
        if (rand(1, 100) <= 5) {
            return [
                'success' => false,
                'error' => api_message('payment_gateway_temporarily_unavailable')
            ];
        }

        return [
            'success' => true,
            'transaction_id' => 'TXN_' . strtoupper(uniqid()),
            'gateway_response' => api_message('payment_processed_successfully'),
            'processed_at' => now()->toISOString(),
        ];
    }

    /**
     * Refund a purchase.
     */
    public function refund(Request $request, CoursePurchase $purchase)
    {
        return $this->errorResponse(api_message('simulated_refunds_are_disabled'), 422);

        $user = $request->user();

        if (! \App\Support\RoleHelper::isAdmin($user)) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        // Security check: Only allow refunds for completed purchases
        if ($purchase->payment_status !== 'completed') {
            return $this->errorResponse(api_message('only_completed_purchases_can_be_refunded'), 422);
        }

        // Security check: Prevent duplicate refunds
        if ($purchase->payment_status === 'refunded') {
            return $this->errorResponse(api_message('purchase_has_already_been_refunded'), 409);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
            'refund_amount' => 'nullable|numeric|min:0|max:' . $purchase->final_amount,
        ]);

        DB::beginTransaction();
        try {
            $refundAmount = $validated['refund_amount'] ?? $purchase->final_amount;
            
            // Process refund through payment gateway
            $refundResult = $this->processRefund($purchase, $refundAmount, $validated['reason']);

            if ($refundResult['success']) {
                $purchase->markAsRefunded($validated['reason'], $refundAmount);

                // Remove course enrollment if applicable
                if ($purchase->course_id) {
                    $purchase->course->enrollments()
                        ->where('user_id', $purchase->user_id)
                        ->update(['status' => 'cancelled']);
                }

                DB::commit();
                return $this->successResponse([
                    'refund' => [
                        'amount' => $refundAmount,
                        'reason' => $validated['reason'],
                        'transaction_id' => $refundResult['transaction_id'],
                    ]
                ], api_message('refund_processed_successfully'));
            } else {
                DB::rollBack();
                return $this->errorResponse(api_message('refund_failed'), 500);
            }
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('refund_failed'), 500);
        }
    }

    /**
     * Process refund through payment gateway.
     */
    private function processRefund(CoursePurchase $purchase, float $amount, string $reason): array
    {
        // This would integrate with actual payment gateways
        // For now, simulate a successful refund
        
        return [
            'success' => true,
            'transaction_id' => 'REF_' . strtoupper(uniqid()),
            'amount' => $amount,
            'reason' => $reason,
        ];
    }
}
