<?php

namespace App\Jobs;

use App\Models\AcademicYearRollover;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Services\AcademicYearService;
use App\Services\EnrollmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessAcademicYearRolloverJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 80;

    public function __construct(public int $rolloverId)
    {
    }

    public function handle(AcademicYearService $years, EnrollmentService $enrollments): void
    {
        $rollover = AcademicYearRollover::query()->find($this->rolloverId);
        if (! $rollover || $rollover->status === 'completed') {
            return;
        }

        $rollover->update(['status' => 'running']);
        $from = $rollover->from_year;
        $deactivated = 0;
        $paymentsExpired = 0;
        $requestsExpired = 0;

        try {
            CourseEnrollment::query()
                ->where('academic_year', $from)
                ->whereIn('status', ['active', 'completed'])
                ->orderBy('id')
                ->chunkById(100, function ($rows) use (&$deactivated) {
                    $ids = $rows->pluck('id');
                    $deactivated += CourseEnrollment::query()->whereIn('id', $ids)->update(['status' => 'inactive']);
                });

            Payment::query()
                ->where('academic_year', $from)
                ->where('status', 'pending')
                ->orderBy('id')
                ->chunkById(50, function ($payments) use (&$paymentsExpired) {
                    foreach ($payments as $payment) {
                        CancelFawryPaymentJob::dispatch($payment->id)->afterCommit();
                        $paymentsExpired++;
                    }
                });

            PaymentRequest::query()
                ->where('academic_year', $from)
                ->where('status', 'pending')
                ->orderBy('id')
                ->chunkById(100, function ($rows) use (&$requestsExpired) {
                    $ids = $rows->pluck('id');
                    $requestsExpired += PaymentRequest::query()->whereIn('id', $ids)->update([
                        'status' => 'expired',
                        'open_slot' => null,
                    ]);
                });

            $current = $years->current();
            Course::query()->orderBy('id')->chunkById(50, function ($courses) use ($enrollments, $current) {
                foreach ($courses as $course) {
                    $enrollments->recountStudents($course);
                }
            });

            $rollover->update([
                'status' => 'completed',
                'enrollments_deactivated' => $deactivated,
                'payments_expired' => $paymentsExpired,
                'requests_expired' => $requestsExpired,
            ]);
        } catch (\Throwable $e) {
            $rollover->update(['status' => 'failed', 'error' => $e->getMessage()]);
            throw $e;
        }
    }
}
