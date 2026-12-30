<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\PaymentFulfilmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PollPendingFawryPaymentsJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 80;

    public function handle(PaymentFulfilmentService $fulfilment): void
    {
        Payment::query()
            ->where('status', 'pending')
            ->where('gateway', 'fawry')
            ->orderBy('id')
            ->chunkById(50, function ($payments) use ($fulfilment) {
                foreach ($payments as $payment) {
                    if ($payment->last_status_checked_at && $payment->last_status_checked_at->gt(now()->subSeconds((int) config('fawry.status_throttle_seconds', 15)))) {
                        continue;
                    }
                    $fulfilment->confirmAndFulfil($payment);
                }
            });
    }
}
