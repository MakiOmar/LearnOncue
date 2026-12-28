<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Currency;
use App\Models\PaymentRequest;
use App\Services\LessonAccessService;
use App\Support\Pagination;
use App\Support\PaymentReference;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentRequestController extends Controller
{
    use ApiResponse;

    public function __construct(private LessonAccessService $access)
    {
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

        return $this->successResponse($page, 'Payment requests retrieved successfully');
    }

    public function store(Request $request, Course $course)
    {
        $validated = $request->validate([
            'payment_method' => 'required|in:instapay,vodafone_cash,bank_transfer',
            'reference' => 'required|string|max:120',
            'notes' => 'nullable|string|max:500',
        ]);

        $user = $request->user();
        if (! RoleHelper::isStudent($user)) {
            return $this->errorResponse('Only students can submit payment requests', 403);
        }

        if ($course->status !== 'published' || $course->pricing_type === 'free') {
            return $this->errorResponse('Course is not available for paid enrollment', 422);
        }

        if ($course->isEnrolledBy($user->id)) {
            return $this->errorResponse('You are already enrolled in this course', 409);
        }

        $existingPending = PaymentRequest::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->where('status', 'pending')
            ->exists();

        if ($existingPending) {
            return $this->errorResponse('You already have a pending payment request for this course', 409);
        }

        $normalized = PaymentReference::normalize($validated['reference']);
        if ($normalized === '') {
            return $this->validationErrorResponse(['reference' => ['The payment reference is invalid.']]);
        }

        try {
            $paymentRequest = PaymentRequest::create([
                'user_id' => $user->id,
                'course_id' => $course->id,
                'status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'raw_reference' => $validated['reference'],
                'normalized_reference' => $normalized,
                'amount' => $course->sale_price ?: $course->price,
                'notes' => $validated['notes'] ?? null,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return $this->errorResponse('This payment reference has already been used', 409);
        }

        return $this->successResponse($paymentRequest, 'Payment request submitted successfully', 201);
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

        $enrollment = $this->approveRequest($request->user()->id, $paymentRequest);

        return $this->successResponse($enrollment, 'Payment request approved and student enrolled');
    }

    public function reject(Request $request, PaymentRequest $paymentRequest)
    {
        if (! $this->canReview($request->user(), $paymentRequest)) {
            return $this->errorResponse('Access denied', 403);
        }

        $validated = $request->validate(['rejection_reason' => 'required|string|max:500']);

        if ($paymentRequest->status === 'approved') {
            return $this->errorResponse('Approved requests cannot be rejected', 422);
        }

        $paymentRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'rejection_reason' => trim($validated['rejection_reason']),
        ]);

        return $this->successResponse($paymentRequest->fresh(), 'Payment request rejected');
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
            return $this->errorResponse('Access denied', 403);
        }

        $pending = $items->where('status', 'pending');
        DB::transaction(function () use ($pending, $validated, $user) {
            foreach ($pending as $item) {
                if ($validated['action'] === 'approve') {
                    $this->approveRequest($user->id, $item);
                } else {
                    $item->update([
                        'status' => 'rejected',
                        'reviewed_by' => $user->id,
                        'reviewed_at' => now(),
                        'rejection_reason' => trim($validated['rejection_reason']),
                    ]);
                }
            }
        });

        return $this->successResponse(['action' => $validated['action'], 'affected_count' => $pending->count()], 'Payment requests reviewed successfully');
    }

    private function approveRequest(int $reviewerId, PaymentRequest $paymentRequest)
    {
        return DB::transaction(function () use ($reviewerId, $paymentRequest) {
            $locked = PaymentRequest::whereKey($paymentRequest->id)->lockForUpdate()->first();
            if (! $locked) {
                return null;
            }

            $course = Course::find($locked->course_id);
            if ($locked->status !== 'approved') {
                $locked->update([
                    'status' => 'approved',
                    'reviewed_by' => $reviewerId,
                    'rejection_reason' => null,
                    'reviewed_at' => now(),
                ]);
            }

            $existing = $course->enrollments()->where('user_id', $locked->user_id)->first();
            if ($existing) {
                if ($existing->status !== 'active') {
                    $existing->update(['status' => 'active']);
                }

                return $existing;
            }

            $created = $course->enrollments()->create([
                'user_id' => $locked->user_id,
                'status' => 'active',
                'enrolled_at' => now(),
            ]);
            $course->increment('students_count');

            return $created;
        });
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
