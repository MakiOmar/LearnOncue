<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReceiptJob;
use App\Models\CoursePurchase;
use App\Models\SiteSetting;
use App\Models\SiteSettingTranslation;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class PaymentReceiptBrandTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_receipt_subject_uses_the_settings_site_name(): void
    {
        $this->seedWorld();
        SiteSetting::query()->updateOrCreate(['key' => 'default_language'], ['value' => 'ar']);
        SiteSettingTranslation::updateOrCreate(['locale' => 'ar'], ['site_name' => 'منصة الاختبار']);
        Cache::forget('site_settings');
        Cache::forget('site_setting_translations');

        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $purchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 100,
            'final_amount' => 100,
            'currency' => 'EGP',
            'payment_status' => 'completed',
            'payment_method' => 'manual',
            'academic_year' => '2026/2027',
        ]);

        (new SendPaymentReceiptJob($purchase->id))->handle(app(SettingsService::class));

        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame('منصة الاختبار payment receipt', $messages[0]->getOriginalMessage()->getSubject());
        $this->assertStringNotContainsString('LearnOnCue', (string) $messages[0]->getOriginalMessage()->getSubject());
    }

    public function test_receipt_subject_stays_neutral_when_the_site_name_is_empty(): void
    {
        $this->seedWorld();
        SiteSettingTranslation::query()->where('locale', 'ar')->update(['site_name' => '']);
        Cache::forget('site_settings');
        Cache::forget('site_setting_translations');

        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $purchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 100,
            'final_amount' => 100,
            'currency' => 'EGP',
            'payment_status' => 'completed',
            'payment_method' => 'manual',
            'academic_year' => '2026/2027',
        ]);

        (new SendPaymentReceiptJob($purchase->id))->handle(app(SettingsService::class));

        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame('Payment receipt', $messages[0]->getOriginalMessage()->getSubject());
    }
}
