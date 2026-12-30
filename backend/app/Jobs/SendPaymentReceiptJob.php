<?php

namespace App\Jobs;

use App\Models\CoursePurchase;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendPaymentReceiptJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 30;

    public function __construct(public int $purchaseId)
    {
    }

    public function handle(): void
    {
        $purchase = CoursePurchase::with(['user', 'course'])->find($this->purchaseId);
        if (! $purchase || ! $purchase->user?->email) {
            return;
        }

        try {
            Mail::raw(
                'Your payment for '.($purchase->course?->title ?? 'a course').' was confirmed for academic year '.$purchase->academic_year.'.',
                function ($message) use ($purchase) {
                    $message->to($purchase->user->email)->subject('LearnOnCue payment receipt');
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Payment receipt mail failed', ['purchase_id' => $this->purchaseId, 'error' => $e->getMessage()]);
        }
    }
}
