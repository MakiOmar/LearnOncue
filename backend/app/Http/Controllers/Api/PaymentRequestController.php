<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Currency;
use App\Models\PaymentRequest;
use App\Services\CheckoutService;
use App\Services\LessonAccessService;
use App\Services\PaymentFulfilmentService;
use App\Support\Pagination;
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
        $filters = $request->validate([
            'status' => 'nullable|in:pending,approved,rejected',
            'search' => 'nullable|string|max:100',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d',
        ]);

        $user = $request->user();
        $query = PaymentRequest::with([
            'user:id,name,email',
            'course:id,title,instructor_id,currency_id',
            'course.currency:id,code,symbol',
        ]);

        if (RoleHelper::isAdmin($user)) {
            // all
        } elseif (RoleHelper::isTeacher($user)) {
            $query->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id));
        } else {
            $query->where('user_id', $user->id);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from'].' 00:00:00');
        }
        if (! empty($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to'].' 23:59:59');
        }
        if ($like = Pagination::like($filters['search'] ?? null)) {
            $query->where(fn ($q) => $q->where('raw_reference', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orWhereHas('course', function ($c) use ($filters) {
                    \App\Support\LocaleListing::searchTranslation($c, 'title', (string) ($filters['search'] ?? ''));
                }));
        }

        if ($request->input('sort_by') === 'pending') {
            $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END");
        }

        Pagination::sort($query, $request, ['created_at', 'amount', 'status']);
        $page = $query->paginate(Pagination::perPage($request, 20));

        $default = Currency::defaultCode();
        $page->getCollection()->each(fn (PaymentRequest $item) => $item->setAttribute('currency_code', $item->course?->currency?->code ?? $default));
        \App\Support\TranslationApiHelper::presentNestedLoaded($page, $request, false);

        return $this->successResponse($page, api_message('payment_requests_retrieved_successfully'));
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
            return $this->errorResponse(api_message('this_payment_reference_has_already_been_used'), 409);
        } catch (\RuntimeException $e) {
            $code = in_array($e->getCode(), [400, 403, 404, 409, 422], true) ? $e->getCode() : 422;

            return $this->errorResponse($e->getMessage(), $code);
        }

        return $this->successResponse($result['payment_request'], api_message('payment_request_submitted_successfully'), 201);
    }

    public function show(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canView($request->user(), $paymentRequest)) {
            return $this->errorResponse(api_message('payment_request_not_found'), 404);
        }

        $paymentRequest->load(['user:id,name,email', 'course:id,title,slug,instructor_id']);
        \App\Support\TranslationApiHelper::presentNestedLoaded($paymentRequest, $request, false);

        return $this->successResponse($paymentRequest);
    }

    public function approve(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canReview($request->user(), $paymentRequest)) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        try {
            if ($paymentRequest->status === 'approved') {
                $enrollment = $paymentRequest->course->enrollments()
                    ->where('user_id', $paymentRequest->user_id)
                    ->where('academic_year', $paymentRequest->academic_year)
                    ->first();

                return $this->successResponse($enrollment, api_message('payment_request_approved_and_student_enrolled'));
            }

            $this->fulfilment->fulfilManual($paymentRequest, $request->user());
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        $enrollment = $paymentRequest->fresh()->course->enrollments()
            ->where('user_id', $paymentRequest->user_id)
            ->latest('id')
            ->first();

        return $this->successResponse($enrollment, api_message('payment_request_approved_and_student_enrolled'));
    }

    public function reject(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canReview($request->user(), $paymentRequest)) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        $validated = $request->validate(['rejection_reason' => 'required|string|max:500']);

        if ($paymentRequest->status === 'approved') {
            return $this->errorResponse(api_message('approved_requests_cannot_be_rejected'), 422);
        }

        if ($paymentRequest->status !== 'pending') {
            return $this->errorResponse(api_message('only_pending_requests_can_be_rejected'), 422);
        }

        $paymentRequest->update([
            'status' => 'rejected',
            'open_slot' => null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => trim($validated['rejection_reason']),
        ]);
        $paymentRequest->purchase?->update(['payment_status' => 'failed', 'open_slot' => null]);

        return $this->successResponse($paymentRequest->fresh(), api_message('payment_request_rejected'));
    }

    public function bulkReview(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'integer|distinct|exists:payment_requests,id',
            'rejection_reason' => 'required_if:action,reject|nullable|string|max:500',
        ]);

        $user = $request->user();
        $items = PaymentRequest::with('course')->whereIn('id', $validated['ids'])->get();
        if ($items->contains(fn (PaymentRequest $item) => ! $this->canReview($user, $item))) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        $pending = $items->where('status', 'pending');
        if ($validated['action'] === 'approve') {
            try {
                foreach ($pending as $item) {
                    $this->fulfilment->fulfilManual($item, $user);
                }
            } catch (\RuntimeException $e) {
                return $this->errorResponse($e->getMessage(), 422);
            }
        } else {
            DB::transaction(function () use ($pending, $validated, $user) {
                foreach ($pending as $item) {
                    $item->update([
                        'status' => 'rejected',
                        'open_slot' => null,
                        'reviewed_by' => $user->id,
                        'reviewed_at' => now(),
                        'rejection_reason' => trim($validated['rejection_reason']),
                    ]);
                    $item->purchase?->update(['payment_status' => 'failed', 'open_slot' => null]);
                }
            });
        }

        return $this->successResponse(['action' => $validated['action'], 'affected_count' => $pending->count()], api_message('payment_requests_reviewed_successfully'));
    }

    public function releaseReference(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canReview($request->user(), $paymentRequest)) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        if ($paymentRequest->status !== 'rejected') {
            return $this->errorResponse(api_message('only_rejected_references_can_be_released'), 422);
        }

        $paymentRequest->update(['normalized_reference' => null]);

        return $this->successResponse($paymentRequest->fresh(), api_message('payment_reference_released'));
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
