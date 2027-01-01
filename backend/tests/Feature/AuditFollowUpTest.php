<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReceiptJob;
use App\Models\CoursePurchase;
use App\Models\Currency;
use App\Models\CurrencySetting;
use App\Models\SiteLanguage;
use App\Services\CurrencyExchangeService;
use App\Services\Video\GumletClient;
use App\Support\PublicCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class AuditFollowUpTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_unapproved_teacher_can_draft_but_not_publish_lessons_and_quizzes(): void
    {
        $teacher = $this->makeUser('teacher', ['approval_status' => 'pending']);
        $course = $this->makeCourse($teacher);
        Sanctum::actingAs($teacher);
        $payload = ['translations' => ['ar' => ['title' => 'درس', 'content' => 'نص']], 'type' => 'text'];
        $url = '/api/courses/'.$course->id.'/lessons';

        $this->postJson($url, $payload + ['is_published' => true])->assertForbidden();
        $lessonId = $this->postJson($url, $payload)->assertCreated()->json('data.id');
        $this->putJson($url.'/'.$lessonId, ['status' => 'published'])->assertForbidden();
        $this->putJson($url.'/'.$lessonId, ['is_published' => true])->assertForbidden();

        $quiz = $this->makeQuiz($course, null, ['status' => 'draft', 'published_at' => null]);
        $this->putJson('/api/quizzes/'.$quiz->id, ['status' => 'published'])->assertForbidden();

        $live = $this->makeLesson($course, ['type' => 'quiz']);
        $linked = $this->makeQuiz($course, $live, ['status' => 'draft', 'published_at' => null]);
        $this->putJson($url.'/'.$live->id, ['duration_minutes' => 5])->assertOk();
        $this->assertSame('draft', $linked->fresh()->status);

        $teacher->update(['approval_status' => 'approved']);
        $this->putJson($url.'/'.$lessonId, ['status' => 'published'])->assertOk();
        $this->putJson('/api/quizzes/'.$quiz->id, ['status' => 'published'])->assertOk();
    }

    public function test_currency_and_language_changes_invalidate_the_public_cache(): void
    {
        foreach ([Currency::create(['code' => 'QAA', 'name' => 'Q', 'symbol' => 'Q', 'position' => 'before', 'decimal_places' => 2, 'decimal_separator' => '.', 'thousands_separator' => ',', 'is_active' => true, 'sort_order' => 50]), SiteLanguage::firstOrFail(), CurrencySetting::getSettings()] as $model) {
            $before = PublicCache::version();
            $model->touch();
            $model->save();
            $this->assertGreaterThan($before, PublicCache::version(), $model::class);
        }
    }

    public function test_outbound_clients_use_https_and_timeouts(): void
    {
        $seen = [];
        Http::fake(function ($request, $options) use (&$seen) {
            $seen[] = [$request->url(), $options['timeout'], $options['connect_timeout']];

            return Http::response(['rates' => ['EUR' => 1], 'quotes' => ['USDEUR' => 1], 'conversion_rate' => 1]);
        });

        foreach (['fixer.io', 'currencylayer', 'exchangerate-api'] as $provider) {
            CurrencySetting::updateSettings(['api_provider' => $provider, 'api_key' => 'k']);
            $this->assertTrue(app(CurrencyExchangeService::class)->testApiConnection()['success']);
        }
        config(['services.gumlet.api_base' => 'https://gumlet.test']);
        app(GumletClient::class)->createUpload(['title' => 'x']);

        $this->assertCount(4, $seen);
        foreach ($seen as [$url, $timeout, $connect]) {
            $this->assertStringStartsWith('https://', $url);
            $this->assertSame(10, $timeout);
            $this->assertSame(3, $connect);
        }
    }

    public function test_receipt_uses_the_student_language_preference(): void
    {
        $course = $this->makeCourse($this->makeUser('teacher'), ['translations' => ['ar' => ['title' => 'رياضيات'], 'en' => ['title' => 'Maths']]]);

        foreach (['Arabic' => 'تم تأكيد دفعك مقابل رياضيات', 'English' => 'Your payment for Maths'] as $preference => $expected) {
            $student = $this->makeUser('student', ['language_preference' => $preference]);
            $purchase = CoursePurchase::create(['user_id' => $student->id, 'course_id' => $course->id, 'purchase_type' => 'course', 'amount' => 10, 'final_amount' => 10, 'currency' => 'EGP', 'payment_status' => 'completed', 'academic_year' => '2026/2027']);
            app()->call([new SendPaymentReceiptJob($purchase->id), 'handle']);

            $body = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody();
            $this->assertStringContainsString($expected, $body);
        }
    }

    public function test_password_reset_responses_use_the_api_envelope(): void
    {
        Notification::fake();
        $user = $this->makeUser('student');

        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
            ->assertOk()->assertJsonPath('success', true)->assertJsonStructure(['message', 'data']);
        $this->postJson('/api/auth/forgot-password', [])->assertStatus(422)->assertJsonStructure(['errors' => ['email']]);
        $this->postJson('/api/auth/verify-reset-token', ['email' => $user->email, 'token' => 'bad'])
            ->assertStatus(400)->assertJsonPath('success', false);
    }
}
