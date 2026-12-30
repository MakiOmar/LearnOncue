<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\PaymentRequest;
use App\Services\CheckoutService;
use App\Services\LessonAccessService;
use App\Services\PaymentFulfilmentService;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentRequestController extends Controller
{
    use ApiResponse;

    public function __construct(
        private LessonAccessService $access,
        private CheckoutService $checkout,
        private PaymentFulfilmentService $fulfilment,
    ) {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $query = PaymentRequest::with(['user:id,name,email', 'course:id,title,title_ar,instructor_id']);

        if (RoleHelper::isAdmin($user)) {
            // all
        } elseif (RoleHelper::isTeacher($user)) {
            $query->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id));
        } else {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        return $this->successResponse($query->latest()->paginate(20), 'Payment requests retrieved successfully');
    }

    public function store(Request $request, Course $course)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:instapay,vodafone_cash,bank_transfer',
            'reference' => 'required|string|max:120',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $result = $this->checkout->checkout($request->user(), $course, array_merge($validated, ['method' => 'manual']));
        } catch (\Illuminate\Database\QueryException $e) {
            return $this->errorResponse('This payment reference has already been used', 409);
        } catch (\RuntimeException $e) {
            $code = in_array($e->getCode(), [400, 403, 404, 409, 422], true) ? $e->getCode() : 422;

            return $this->errorResponse($e->getMessage(), $code);
        }

        return $this->successResponse($result['payment_request'], 'Payment request submitted successfully', 201);
    }

    public function show(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canView($request->user(), $paymentRequest)) {
            return $this->errorResponse('Payment request not found', 404);
        }

        return $this->successResponse($paymentRequest->load(['user:id,name,email', 'course:id,title,instructor_id']));
    }

    public function approve(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canReview($request->user(), $paymentRequest)) {
            return $this->errorResponse('Access denied', 403);
        }

        try {
            if ($paymentRequest->status === 'approved') {
                $enrollment = $paymentRequest->course->enrollments()
                    ->where('user_id', $paymentRequest->user_id)
                    ->where('academic_year', $paymentRequest->academic_year)
                    ->first();

                return $this->successResponse($enrollment, 'Payment request approved and student enrolled');
            }

            $this->fulfilment->fulfilManual($paymentRequest, $request->user());
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        $enrollment = $paymentRequest->fresh()->course->enrollments()
            ->where('user_id', $paymentRequest->user_id)
            ->latest('id')
            ->first();

        return $this->successResponse($enrollment, 'Payment request approved and student enrolled');
    }

    public function reject(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canReview($request->user(), $paymentRequest)) {
            return $this->errorResponse('Access denied', 403);
        }

        if ($paymentRequest->status === 'approved') {
            return $this->errorResponse('Approved requests cannot be rejected', 422);
        }

        if ($paymentRequest->status !== 'pending') {
            return $this->errorResponse('Only pending requests can be rejected', 422);
        }

        $paymentRequest->update([
            'status' => 'rejected',
            'open_slot' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'notes' => $request->input('notes', $paymentRequest->notes),
        ]);
        $paymentRequest->purchase?->update(['payment_status' => 'failed', 'open_slot' => null]);

        return $this->successResponse($paymentRequest->fresh(), 'Payment request rejected');
    }

    public function releaseReference(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canReview($request->user(), $paymentRequest)) {
            return $this->errorResponse('Access denied', 403);
        }

        if ($paymentRequest->status !== 'rejected') {
            return $this->errorResponse('Only rejected references can be released', 422);
        }

        $paymentRequest->update(['normalized_reference' => null]);

        return $this->successResponse($paymentRequest->fresh(), 'Payment reference released');
    }

    private function canView($user, PaymentRequest $paymentRequest): bool
    {
        if (RoleHelper::isAdmin($user) || (int) $paymentRequest->user_id === (int) $user->id) {
            return true;
        }

        return $this->canReview($user, $paymentRequest);
    }

    private function canReview($user, PaymentRequest $paymentRequest): bool
    {
        $paymentRequest->loadMissing('course');

        return $this->access->canManageCourse($user, $paymentRequest->course);
    }
}
