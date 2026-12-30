<?php

namespace App\Jobs;

use App\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CancelUnpaidCoursePaymentsJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 60;

    public function __construct(public int $courseId)
    {
    }

    public function handle(): void
    {
        Payment::query()
            ->where('course_id', $this->courseId)
            ->where('status', 'pending')
            ->orderBy('id')
            ->chunkById(50, function ($payments) {
                foreach ($payments as $payment) {
                    CancelFawryPaymentJob::dispatch($payment->id)->afterCommit();
                }
            });
    }
}
