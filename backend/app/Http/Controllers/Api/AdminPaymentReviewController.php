<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CoursePurchase;
use App\Models\Payment;
use App\Services\PaymentFulfilmentService;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AdminPaymentReviewController extends Controller
{
    use ApiResponse;

    public function needsReview(Request $request)
    {
        $query = CoursePurchase::with(['user:id,name,email', 'course:id,title,title_ar,instructor_id'])
            ->where('payment_status', 'paid_needs_review')
            ->latest();

        return $this->successResponse($query->paginate(20), api_message('purchases_awaiting_review'));
    }

    public function fawryPayments(Request $request)
    {
        $user = $request->user();
        $query = Payment::with(['user:id,name,email', 'course:id,title,title_ar,instructor_id'])
            ->where('gateway', 'fawry')
            ->latest();

        if (! RoleHelper::isAdmin($user)) {
            $query->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id));
        }

        return $this->successResponse($query->paginate(20), api_message('fawry_payments_retrieved'));
    }

    public function grant(Request $request, CoursePurchase $purchase, PaymentFulfilmentService $fulfilment)
    {
        try {
            $fulfilment->grantReview($purchase, $request->user());
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse($purchase->fresh(), api_message('current_year_access_granted'));
    }

    public function offlineRefund(Request $request, CoursePurchase $purchase, PaymentFulfilmentService $fulfilment)
    {
        $validated = $request->validate(['reason' => 'required|string|max:500']);
        $fulfilment->recordOfflineRefund($purchase, $request->user(), $validated['reason']);

        return $this->successResponse($purchase->fresh(), api_message('offline_refund_recorded'));
    }

    public function resetSessions(Request $request, \App\Models\User $user)
    {
        if (! RoleHelper::isStudent($user)) {
            return $this->errorResponse(api_message('session_reset_is_available_for_student_accounts_only'), 422);
        }

        $user->tokens()->delete();
        \App\Models\PlaybackLock::query()->where('user_id', $user->id)->delete();

        return $this->successResponse(null, api_message('student_sessions_reset'));
    }
}
