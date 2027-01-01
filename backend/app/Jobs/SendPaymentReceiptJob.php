<?php

namespace App\Jobs;

use App\Models\CoursePurchase;
use App\Services\SettingsService;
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

    public function handle(SettingsService $settings): void
    {
        $purchase = CoursePurchase::with(['user', 'course.translations'])->find($this->purchaseId);
        if (! $purchase || ! $purchase->user?->email) {
            return;
        }

        try {
            $default = (string) $settings->get('default_language', 'ar');
            $locale = match ($purchase->user->language_preference) {
                'Arabic' => 'ar',
                'English' => 'en',
                default => $default,
            };
            $siteName = trim((string) ($settings->resolvedText($locale)['site_name'] ?? ''));
            if ($siteName === '' && $locale !== $default) {
                $siteName = trim((string) ($settings->resolvedText($default)['site_name'] ?? ''));
            }
            $subject = $siteName !== ''
                ? __('messages.payment_receipt_subject_named', ['site' => $siteName], $locale)
                : __('messages.payment_receipt_subject', [], $locale);
            $course = $purchase->course?->translations->firstWhere('locale', $locale)?->title
                ?: ($purchase->course?->title ?? __('messages.payment_receipt_fallback_course', [], $locale));

            Mail::raw(
                __('messages.payment_receipt_body', ['course' => $course, 'year' => $purchase->academic_year], $locale),
                function ($message) use ($purchase, $subject) {
                    $message->to($purchase->user->email)->subject($subject);
                }
            );
        } catch (\Throwable $e) {
            Log::warning('Payment receipt mail failed', ['purchase_id' => $this->purchaseId, 'error' => $e->getMessage()]);
        }
    }
}
