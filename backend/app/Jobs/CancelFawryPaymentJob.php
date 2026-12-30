<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\CheckoutService;
use App\Services\PaymentFulfilmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CancelFawryPaymentJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public function __construct(public int $paymentId)
    {
    }

    public function handle(CheckoutService $checkout, PaymentFulfilmentService $fulfilment): void
    {
        $payment = Payment::query()->find($this->paymentId);
        if (! $payment || $payment->status !== 'pending') {
            return;
        }

        $result = $fulfilment->confirmAndFulfil($payment);
        if (in_array($result, ['fulfilled', 'already_fulfilled', 'paid_needs_review'], true)) {
            return;
        }

        $checkout->expireOrCancelPayment($payment->fresh());
    }
}
