<?php

namespace App\Services;

use App\Contracts\PaymentGateway;
use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\User;
use App\Services\Payments\FawryPayAtFawryGateway;
use App\Support\CoursePrice;
use App\Support\EgyptianPhone;
use App\Support\PaymentReference;
use App\Support\RoleHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class CheckoutService
{
    public function __construct(
        private AcademicYearService $years,
        private StudentCatalogService $catalog,
        private EnrollmentService $enrollments,
        private PaymentGateway $gateway,
    ) {
    }

    public function checkout(User $student, Course $course, array $input): array
    {
        if (! RoleHelper::isStudent($student)) {
            throw new RuntimeException(api_message('only_students_can_checkout'), 403);
        }

        if ($course->status !== 'published' || ! $course->published_at || $course->published_at->isFuture()) {
            throw new RuntimeException(api_message('course_is_not_available'), 422);
        }

        $year = $this->years->current();
        if (! $year) {
            throw new RuntimeException(api_message('current_academic_year_is_not_configured'), 422);
        }

        if (! $this->catalog->studentMatchesCourse($student, $course)) {
            throw new RuntimeException(api_message('course_not_found'), 404);
        }

        if ($this->enrollments->hasCurrentYearAccess($student, $course)) {
            throw new RuntimeException(api_message('you_already_have_access_to_this_course_this_academic_year'), 400);
        }

        if ($course->pricing_type === 'free') {
            throw new RuntimeException(api_message('free_courses_are_enrolled_without_checkout'), 422);
        }

        $method = $input['method'] ?? null;
        if (! in_array($method, ['fawry', 'manual'], true)) {
            throw new RuntimeException(api_message('checkout_method_is_required'), 422);
        }

        if (! $this->methodAllowed($course, $method)) {
            throw new RuntimeException(api_message('this_payment_method_is_not_available_for_this_course'), 422);
        }

        return DB::transaction(function () use ($student, $course, $input, $method, $year) {
            Course::query()->whereKey($course->id)->lockForUpdate()->first();

            $purchase = CoursePurchase::query()
                ->where('user_id', $student->id)
                ->where('course_id', $course->id)
                ->where('academic_year', $year)
                ->where('open_slot', CoursePurchase::OPEN_SLOT)
                ->lockForUpdate()
                ->first();

            $amount = CoursePrice::chargeAmount($course);
            $currency = strtoupper((string) ($course->currency?->code ?? 'EGP'));

            if (! $purchase) {
                $purchase = CoursePurchase::create([
                    'user_id' => $student->id,
                    'course_id' => $course->id,
                    'purchase_type' => 'course',
                    'amount' => $course->price,
                    'discount_amount' => max(0, (float) $course->price - $amount),
                    'final_amount' => $amount,
                    'currency' => 'EGP',
                    'payment_status' => 'pending',
                    'payment_method' => $method === 'fawry' ? 'fawry' : ($input['payment_method'] ?? 'instapay'),
                    'academic_year' => $year,
                    'instructor_id' => $course->instructor_id,
                    'open_slot' => CoursePurchase::OPEN_SLOT,
                    'purchased_at' => now(),
                ]);
            } else {
                if ((float) $purchase->final_amount !== $amount) {
                    throw new RuntimeException(api_message('course_price_changed_cancel_the_open_invoice_and_try_again'), 409);
                }
            }

            if ($method === 'manual') {
                return $this->checkoutManual($student, $course, $purchase, $input, $year);
            }

            return $this->checkoutFawry($student, $course, $purchase, $year, $input);
        });
    }

    public function methodAllowed(Course $course, string $method): bool
    {
        $methods = $course->checkout_methods ?: 'manual';
        if ($method === 'manual') {
            return in_array($methods, ['manual', 'both'], true);
        }

        if ($method === 'fawry') {
            return in_array($methods, ['fawry', 'both'], true) && $this->gateway->isConfigured();
        }

        return false;
    }

    private function checkoutManual(User $student, Course $course, CoursePurchase $purchase, array $input, string $year): array
    {
        $openPayment = Payment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->where('academic_year', $year)
            ->where('open_slot', Payment::OPEN_SLOT)
            ->lockForUpdate()
            ->first();

        if ($openPayment) {
            throw new RuntimeException(api_message('a_fawry_payment_is_already_open_for_this_course_cancel_it_before_submitting_a_manual_request'), 409);
        }

        $paymentMethod = $input['payment_method'] ?? null;
        if (! in_array($paymentMethod, ['instapay', 'vodafone_cash', 'bank_transfer'], true)) {
            throw new RuntimeException(api_message('choose_instapay_vodafone_cash_or_bank_transfer'), 422);
        }

        $raw = trim((string) ($input['reference'] ?? ''));
        $normalized = PaymentReference::normalize($raw);
        if ($normalized === '') {
            throw new RuntimeException(api_message('payment_reference_is_required'), 422);
        }

        $existing = PaymentRequest::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->where('academic_year', $year)
            ->where('status', 'pending')
            ->lockForUpdate()
            ->first();

        if ($existing) {
            throw new RuntimeException(api_message('you_already_have_a_pending_payment_request_for_this_course'), 409);
        }

        $taken = PaymentRequest::query()
            ->where('normalized_reference', $normalized)
            ->lockForUpdate()
            ->exists();
        if ($taken) {
            throw new RuntimeException(api_message('this_payment_reference_has_already_been_used'), 409);
        }

        $request = PaymentRequest::create([
                'user_id' => $student->id,
                'course_id' => $course->id,
                'academic_year' => $year,
                'course_purchase_id' => $purchase->id,
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'raw_reference' => $raw,
                'normalized_reference' => $normalized,
                'amount' => $purchase->final_amount,
                'notes' => $input['notes'] ?? null,
                'open_slot' => 'open',
            ]);

        $purchase->update([
            'payment_method' => $paymentMethod,
            'payment_status' => 'pending',
        ]);

        return [
            'method' => 'manual',
            'purchase' => $purchase->fresh(),
            'payment_request' => $request,
        ];
    }

    private function checkoutFawry(User $student, Course $course, CoursePurchase $purchase, string $year, array $input): array
    {
        if (strtoupper((string) ($purchase->currency ?: 'EGP')) !== 'EGP') {
            throw new RuntimeException(api_message('fawry_checkout_requires_egp'), 422);
        }

        $phone = EgyptianPhone::normalize($input['phone'] ?? $student->phone);
        if (! $phone) {
            throw new RuntimeException(api_message('a_valid_egyptian_mobile_number_is_required_for_fawry'), 422);
        }
        if (! filled($student->email)) {
            throw new RuntimeException(api_message('email_is_required_for_fawry'), 422);
        }
        $student->update(['phone' => $phone]);

        $pendingRequest = PaymentRequest::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->where('academic_year', $year)
            ->where('status', 'pending')
            ->lockForUpdate()
            ->first();
        if ($pendingRequest) {
            $pendingRequest->update(['status' => 'cancelled', 'open_slot' => null]);
        }

        $payment = Payment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->where('academic_year', $year)
            ->where('open_slot', Payment::OPEN_SLOT)
            ->lockForUpdate()
            ->first();

        $amount = (float) $purchase->final_amount;

        if ($payment && $payment->expires_at && $payment->expires_at->isFuture()
            && (float) $payment->amount === $amount
            && filled($payment->gateway_reference)
            && $payment->status === 'pending') {
            return [
                'method' => 'fawry',
                'purchase' => $purchase->fresh(),
                'payment' => $this->publicPayment($payment),
            ];
        }

        if ($payment) {
            $this->expireOrCancelPayment($payment);
        }

        $payment = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_purchase_id' => $purchase->id,
            'academic_year' => $year,
            'gateway' => $this->gateway->name(),
            'merchant_ref_num' => 'CRS-'.$student->id.'-'.$course->id.'-'.Str::upper(Str::random(10)),
            'amount' => $amount,
            'currency' => 'EGP',
            'status' => 'pending',
            'open_slot' => Payment::OPEN_SLOT,
            'expires_at' => now()->addHours((int) config('fawry.code_ttl_hours', 48)),
        ]);

        $language = ($student->language_preference === 'English') ? 'en-gb' : 'ar-eg';
        $charge = $this->gateway->createCharge($payment, $student->fresh(), $language);

        if ($charge->timeout) {
            $status = $this->gateway->getStatus($payment);
            if ($status->ok && filled($status->referenceNumber)) {
                $payment->update([
                    'gateway_reference' => $status->referenceNumber,
                    'gateway_order_status' => $status->orderStatus,
                    'gateway_fees' => $status->fees,
                    'gateway_meta' => $status->raw,
                ]);
            } elseif ($status->errorCode === '9938') {
                $payment->markTerminal('failed');
                throw new RuntimeException(api_message('fawry_could_not_create_a_payment_code_please_try_again'), 502);
            } else {
                throw new RuntimeException(api_message('fawry_timed_out_refresh_payment_status_shortly'), 502);
            }
        } elseif (! $charge->ok) {
            if (in_array($charge->errorCode, ['9938', '9901', '9946'], true) || filled($charge->errorCode)) {
                $payment->markTerminal('failed');
            }
            throw new RuntimeException($charge->errorMessage ?: api_message('fawry_charge_failed'), 502);
        } else {
            $payment->update([
                'gateway_reference' => $charge->referenceNumber,
                'gateway_order_status' => $charge->orderStatus,
                'gateway_fees' => $charge->fees,
                'gateway_meta' => $charge->raw,
            ]);
        }

        $purchase->update(['payment_method' => 'fawry', 'payment_status' => 'pending']);

        return [
            'method' => 'fawry',
            'purchase' => $purchase->fresh(),
            'payment' => $this->publicPayment($payment->fresh()),
        ];
    }

    public function expireOrCancelPayment(Payment $payment): void
    {
        if ($payment->status !== 'pending') {
            return;
        }

        $status = $this->gateway->getStatus($payment);
        if ($status->ok && $status->isPaid()) {
            app(PaymentFulfilmentService::class)->handlePaidStatus($payment, $status);

            return;
        }

        if (filled($payment->gateway_reference) && $status->ok && $status->isUnpaid()) {
            $this->gateway->cancelUnpaid($payment);
        }

        $payment->markTerminal($payment->expires_at && $payment->expires_at->isPast() ? 'expired' : 'canceled');
    }

    public function publicPayment(Payment $payment): array
    {
        return [
            'id' => $payment->id,
            'status' => $payment->status,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'gateway_reference' => $payment->gateway_reference,
            'gateway_fees' => $payment->gateway_fees,
            'expires_at' => optional($payment->expires_at)?->toIso8601String(),
            'course_id' => $payment->course_id,
            'academic_year' => $payment->academic_year,
        ];
    }
}
