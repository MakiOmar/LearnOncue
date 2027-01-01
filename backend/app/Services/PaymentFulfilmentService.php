<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Jobs\SendPaymentReceiptJob;
use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\User;
use App\Support\Payment\GatewayStatusResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentFulfilmentService
{
    public function __construct(
        private AcademicYearService $years,
        private StudentCatalogService $catalog,
        private EnrollmentService $enrollments,
        private PaymentGateway $gateway,
    ) {
    }

    public function confirmAndFulfil(Payment $payment, ?GatewayStatusResult $knownStatus = null): string
    {
        $status = $knownStatus ?? $this->gateway->getStatus($payment);
        if (! $status->ok) {
            return $status->transient ? 'transient' : 'unconfirmed';
        }

        if ($status->orderAmount !== null && abs((float) $status->orderAmount - (float) $payment->amount) > 0.009) {
            Log::warning('Fawry amount mismatch', ['payment_id' => $payment->id]);

            return 'amount_mismatch';
        }

        $orderStatus = strtoupper((string) $status->orderStatus);
        if (in_array($orderStatus, ['NEW', 'UNPAID'], true)) {
            $payment->update([
                'gateway_order_status' => $orderStatus,
                'gateway_reference' => $status->referenceNumber ?: $payment->gateway_reference,
                'last_status_checked_at' => now(),
            ]);

            return 'pending';
        }

        if (in_array($orderStatus, ['EXPIRED', 'CANCELED', 'CANCELLED', 'FAILED'], true)) {
            $map = ['EXPIRED' => 'expired', 'FAILED' => 'failed', 'CANCELED' => 'canceled', 'CANCELLED' => 'canceled'];
            $payment->markTerminal($map[$orderStatus]);
            $payment->purchase?->update(['payment_status' => $map[$orderStatus], 'open_slot' => null]);

            return $map[$orderStatus];
        }

        if ($orderStatus !== 'PAID') {
            return 'ignored';
        }

        return $this->handlePaidStatus($payment, $status);
    }

    public function handlePaidStatus(Payment $payment, GatewayStatusResult $status): string
    {
        return DB::transaction(function () use ($payment, $status) {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();
            $purchase = CoursePurchase::query()->whereKey($locked->course_purchase_id)->lockForUpdate()->first();
            $student = User::query()->find($locked->user_id);
            $course = $locked->course()->lockForUpdate()->first();

            if ($locked->status === 'paid') {
                return 'already_fulfilled';
            }

            $previousStatus = $locked->status;

            $locked->update([
                'status' => 'paid',
                'open_slot' => null,
                'gateway_order_status' => 'PAID',
                'gateway_reference' => $status->referenceNumber ?: $locked->gateway_reference,
                'gateway_payment_reference' => $status->paymentReference ?: $locked->gateway_payment_reference,
                'gateway_fees' => $status->fees ?? $locked->gateway_fees,
                'gateway_meta' => $status->raw ?: $locked->gateway_meta,
                'paid_at' => $locked->paid_at ?? now(),
                'last_status_checked_at' => now(),
            ]);

            $year = $this->years->current();
            $lateAfterTerminal = in_array($previousStatus, ['canceled', 'expired', 'failed'], true);
            $canGrant = $purchase
                && $student
                && $course
                && $year
                && $locked->academic_year === $year
                && $purchase->academic_year === $year
                && $this->catalog->studentMatchesCourse($student, $course)
                && $purchase->payment_status === 'pending'
                && ! $lateAfterTerminal;

            if (! $canGrant) {
                $purchase?->update([
                    'payment_status' => 'paid_needs_review',
                    'open_slot' => null,
                    'payment_method' => 'fawry',
                ]);

                return 'paid_needs_review';
            }

            $purchase->update([
                'payment_status' => 'completed',
                'payment_method' => 'fawry',
                'open_slot' => null,
                'purchased_at' => now(),
                'transaction_id' => $locked->merchant_ref_num,
            ]);

            $this->enrollments->grantCurrentYear($student, $course);
            SendPaymentReceiptJob::dispatch($purchase->id)->afterCommit();

            return 'fulfilled';
        });
    }

    public function fulfilManual(PaymentRequest $request, User $reviewer): void
    {
        $preview = PaymentRequest::query()->whereKey($request->id)->first();
        if (! $preview || $preview->status !== 'pending') {
            throw new \RuntimeException(api_message('only_current_year_pending_requests_can_be_approved'));
        }

        $year = $this->years->requireCurrent();
        if ($preview->academic_year && $preview->academic_year !== $year) {
            throw new \RuntimeException(api_message('this_payment_request_is_not_for_the_current_academic_year'));
        }

        $openPayment = Payment::query()
            ->where('user_id', $preview->user_id)
            ->where('course_id', $preview->course_id)
            ->where('academic_year', $year)
            ->where('open_slot', Payment::OPEN_SLOT)
            ->first();

        if ($openPayment) {
            $this->cancelOpenFawryPayment($openPayment);
        }

        DB::transaction(function () use ($request, $reviewer, $year) {
            $locked = PaymentRequest::query()->whereKey($request->id)->lockForUpdate()->first();
            if (! $locked || $locked->status !== 'pending') {
                throw new \RuntimeException(api_message('only_current_year_pending_requests_can_be_approved'));
            }

            if (! $locked->academic_year) {
                $locked->academic_year = $year;
                $locked->save();
            }
            if ($locked->academic_year !== $year) {
                throw new \RuntimeException(api_message('this_payment_request_is_not_for_the_current_academic_year'));
            }

            $openPayment = Payment::query()
                ->where('user_id', $locked->user_id)
                ->where('course_id', $locked->course_id)
                ->where('academic_year', $year)
                ->where('open_slot', Payment::OPEN_SLOT)
                ->lockForUpdate()
                ->first();

            if ($openPayment) {
                if ($openPayment->status === 'paid') {
                    throw new \RuntimeException(api_message('fawry_already_marked_this_invoice_paid_review_the_fawry_payment_instead'));
                }
                throw new \RuntimeException(api_message('could_not_cancel_the_open_fawry_payment'));
            }

            $student = User::query()->findOrFail($locked->user_id);
            $course = $locked->course;
            $purchase = $locked->course_purchase_id
                ? CoursePurchase::query()->whereKey($locked->course_purchase_id)->lockForUpdate()->first()
                : null;

            if (! $purchase) {
                $purchase = CoursePurchase::create([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                    'purchase_type' => 'course',
                    'amount' => $locked->amount,
                    'final_amount' => $locked->amount,
                    'currency' => 'EGP',
                    'payment_status' => 'completed',
                    'payment_method' => $locked->payment_method,
                    'academic_year' => $year,
                    'instructor_id' => $course->instructor_id,
                    'open_slot' => null,
                    'purchased_at' => now(),
                    'transaction_id' => $locked->normalized_reference,
                ]);
            } else {
                $purchase->update([
                    'payment_status' => 'completed',
                    'payment_method' => $locked->payment_method,
                    'open_slot' => null,
                    'purchased_at' => now(),
                    'transaction_id' => $locked->normalized_reference,
                ]);
            }

            $locked->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'course_purchase_id' => $purchase->id,
                'open_slot' => null,
            ]);

            $this->enrollments->grantCurrentYear($student, $course);
            SendPaymentReceiptJob::dispatch($purchase->id)->afterCommit();
        });
    }

    private function cancelOpenFawryPayment(Payment $payment): void
    {
        $status = $this->gateway->getStatus($payment);
        if ($status->ok && $status->isPaid()) {
            throw new \RuntimeException(api_message('fawry_already_marked_this_invoice_paid_review_the_fawry_payment_instead'));
        }

        $orderStatus = strtoupper((string) $status->orderStatus);
        $alreadyClosed = $status->ok && in_array($orderStatus, ['EXPIRED', 'CANCELED', 'CANCELLED', 'FAILED'], true);
        if (! $alreadyClosed && (! $status->ok || ! $status->isUnpaid())) {
            throw new \RuntimeException(api_message('could_not_confirm_the_open_fawry_payment_is_unpaid'));
        }

        if (! filled($payment->gateway_reference) && filled($status->referenceNumber)) {
            $payment->update(['gateway_reference' => $status->referenceNumber]);
            $payment->refresh();
        }

        if (! $alreadyClosed && filled($payment->gateway_reference) && ! $this->gateway->cancelUnpaid($payment)) {
            throw new \RuntimeException(api_message('could_not_cancel_the_open_fawry_payment'));
        }

        $payment->markTerminal($alreadyClosed && $orderStatus === 'EXPIRED' ? 'expired' : 'canceled');
    }

    public function grantReview(CoursePurchase $purchase, User $admin): void
    {
        DB::transaction(function () use ($purchase, $admin) {
            $locked = CoursePurchase::query()->whereKey($purchase->id)->lockForUpdate()->first();
            if ($locked->payment_status !== 'paid_needs_review') {
                throw new \RuntimeException(api_message('purchase_is_not_awaiting_review'));
            }

            $student = User::query()->findOrFail($locked->user_id);
            $course = $locked->course;
            if (! $this->catalog->studentMatchesCourse($student, $course)) {
                throw new \RuntimeException(api_message('student_level_no_longer_matches_this_course'));
            }

            $locked->update([
                'payment_status' => 'completed',
                'open_slot' => null,
                'metadata' => array_merge($locked->metadata ?? [], [
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now()->toIso8601String(),
                    'review_action' => 'grant',
                ]),
            ]);

            $this->enrollments->grantCurrentYear($student, $course);
            SendPaymentReceiptJob::dispatch($locked->id)->afterCommit();
        });
    }

    public function courseHasOpenInvoice(Course $course, string $year): bool
    {
        return Payment::query()
            ->where('course_id', $course->id)
            ->where('academic_year', $year)
            ->open()
            ->exists()
            || PaymentRequest::query()
                ->where('course_id', $course->id)
                ->where('academic_year', $year)
                ->open()
                ->exists();
    }

    public function pendingPaymentRequestFor(User $student, Course $course, ?string $year): ?PaymentRequest
    {
        return PaymentRequest::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->when($year, fn ($query) => $query->where('academic_year', $year))
            ->open()
            ->latest('id')
            ->first(['id', 'status', 'payment_method', 'amount', 'created_at']);
    }

    public function recordOfflineRefund(CoursePurchase $purchase, User $admin, string $reason): void
    {
        $purchase->update([
            'payment_status' => 'refunded',
            'open_slot' => null,
            'metadata' => array_merge($purchase->metadata ?? [], [
                'offline_refund' => true,
                'refund_reason' => $reason,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->toIso8601String(),
            ]),
        ]);
    }
}
