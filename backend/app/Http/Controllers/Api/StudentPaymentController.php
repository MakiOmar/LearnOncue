<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\CheckoutService;
use App\Services\PaymentFulfilmentService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class StudentPaymentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private PaymentFulfilmentService $fulfilment,
        private CheckoutService $checkout,
    ) {
    }

    public function show(Request $request, Payment $payment)
    {
        if ((int) $payment->user_id !== (int) $request->user()->id && ! \App\Support\RoleHelper::isAdmin($request->user())) {
            return $this->errorResponse(api_message('payment_not_found'), 404);
        }

        return $this->successResponse($this->checkout->publicPayment($payment), api_message('payment_retrieved'));
    }

    public function refresh(Request $request, Payment $payment)
    {
        if ((int) $payment->user_id !== (int) $request->user()->id) {
            return $this->errorResponse(api_message('payment_not_found'), 404);
        }

        if ($payment->last_status_checked_at && $payment->last_status_checked_at->gt(now()->subSeconds((int) config('fawry.status_throttle_seconds', 15)))) {
            return $this->successResponse($this->checkout->publicPayment($payment->fresh()), api_message('payment_status'));
        }

        $result = $this->fulfilment->confirmAndFulfil($payment);
        if ($result === 'transient') {
            return $this->errorResponse(api_message('could_not_confirm_payment_status_yet'), 503);
        }

        return $this->successResponse([
            'result' => $result,
            'payment' => $this->checkout->publicPayment($payment->fresh()),
        ], api_message('payment_status_refreshed'));
    }

    public function cancel(Request $request, Payment $payment)
    {
        if ((int) $payment->user_id !== (int) $request->user()->id) {
            return $this->errorResponse(api_message('payment_not_found'), 404);
        }

        if ($payment->status !== 'pending') {
            return $this->errorResponse(api_message('only_unpaid_payments_can_be_canceled'), 422);
        }

        try {
            $this->checkout->expireOrCancelPayment($payment);
        } catch (\RuntimeException $e) {
            $code = in_array($e->getCode(), [400, 403, 404, 409, 422, 502], true) ? $e->getCode() : 422;

            return $this->errorResponse($e->getMessage(), $code);
        }

        return $this->successResponse($this->checkout->publicPayment($payment->fresh()), api_message('payment_canceled'));
    }
}
