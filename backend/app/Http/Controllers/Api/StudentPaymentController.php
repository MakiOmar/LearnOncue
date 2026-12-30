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
            return $this->errorResponse('Payment not found', 404);
        }

        return $this->successResponse($this->checkout->publicPayment($payment), 'Payment retrieved');
    }

    public function refresh(Request $request, Payment $payment)
    {
        if ((int) $payment->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Payment not found', 404);
        }

        if ($payment->last_status_checked_at && $payment->last_status_checked_at->gt(now()->subSeconds((int) config('fawry.status_throttle_seconds', 15)))) {
            return $this->successResponse($this->checkout->publicPayment($payment->fresh()), 'Payment status');
        }

        $result = $this->fulfilment->confirmAndFulfil($payment);
        if ($result === 'transient') {
            return $this->errorResponse('Could not confirm payment status yet', 503);
        }

        return $this->successResponse([
            'result' => $result,
            'payment' => $this->checkout->publicPayment($payment->fresh()),
        ], 'Payment status refreshed');
    }

    public function cancel(Request $request, Payment $payment)
    {
        if ((int) $payment->user_id !== (int) $request->user()->id) {
            return $this->errorResponse('Payment not found', 404);
        }

        if ($payment->status !== 'pending') {
            return $this->errorResponse('Only unpaid payments can be canceled', 422);
        }

        $this->checkout->expireOrCancelPayment($payment);

        return $this->successResponse($this->checkout->publicPayment($payment->fresh()), 'Payment canceled');
    }
}
