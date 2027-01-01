<?php

namespace Tests\Feature;

use App\Models\CoursePurchase;
use App\Models\Currency;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\QuizAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class AuditPlaybackQuizPaymentTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_student_can_resume_an_in_progress_quiz_attempt(): void
    {
        [$student, $quiz] = $this->enrolledQuiz(['max_attempts' => 2]);

        Sanctum::actingAs($student);
        $first = $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertCreated();
        $attemptId = $first->json('data.id');

        $resume = $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertOk();
        $this->assertSame($attemptId, $resume->json('data.id'));
        $this->assertSame('in_progress', $resume->json('data.status'));
        $this->assertSame(1, QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $student->id)->count());
    }

    public function test_student_can_start_a_new_attempt_after_completing_and_is_blocked_at_max(): void
    {
        [$student, $quiz] = $this->enrolledQuiz(['max_attempts' => 1]);

        Sanctum::actingAs($student);
        $start = $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertCreated();
        QuizAttempt::query()->whereKey($start->json('data.id'))->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertStatus(403);
    }

    public function test_expired_in_progress_attempt_is_timed_out_and_can_be_restarted(): void
    {
        [$student, $quiz] = $this->enrolledQuiz(['max_attempts' => 2, 'time_limit_minutes' => 10]);

        Sanctum::actingAs($student);
        $first = $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertCreated();
        $attemptId = $first->json('data.id');

        QuizAttempt::query()->whereKey($attemptId)->update([
            'started_at' => now()->subMinutes(11),
        ]);

        $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertStatus(409);
        $restart = $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertCreated();
        $this->assertNotSame($attemptId, $restart->json('data.id'));
        $this->assertSame('in_progress', $restart->json('data.status'));
        $this->assertSame('timeout', QuizAttempt::query()->whereKey($attemptId)->value('status'));
        $this->assertSame(2, QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $student->id)->count());
    }

    public function test_student_cannot_play_or_stream_self_hosted_video_without_a_session(): void
    {
        Storage::fake('lesson_videos');
        [$student, $lesson] = $this->enrolledSelfHostedLesson();

        Sanctum::actingAs($student);
        $student->createToken('playback');
        $this->getJson('/api/lessons/'.$lesson->id.'/playback')->assertStatus(409);

        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'live'])->assertOk();
        $play = $this->getJson('/api/lessons/'.$lesson->id.'/playback?playback_session_id=live')->assertOk();
        $url = $play->json('data.url');
        $this->assertStringContainsString('sid=live', $url);
        $this->get($url)->assertOk();

        $unsigned = preg_replace('/&sid=[^&]*/', '', $url);
        $this->get($unsigned)->assertForbidden();
    }

    public function test_replacing_a_playback_session_invalidates_the_previous_stream_url(): void
    {
        Storage::fake('lesson_videos');
        [$student, $lesson] = $this->enrolledSelfHostedLesson();

        Sanctum::actingAs($student);
        $student->createToken('playback');
        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'first'])->assertOk();
        $firstUrl = $this->getJson('/api/lessons/'.$lesson->id.'/playback?playback_session_id=first')->assertOk()->json('data.url');
        $this->get($firstUrl)->assertOk();

        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', [
            'playback_session_id' => 'second',
            'takeover' => true,
        ])->assertOk();

        $this->get($firstUrl)->assertForbidden();
        $secondUrl = $this->getJson('/api/lessons/'.$lesson->id.'/playback?playback_session_id=second')->assertOk()->json('data.url');
        $this->get($secondUrl)->assertOk();
    }

    public function test_manual_approval_stops_when_fawry_cancel_fails(): void
    {
        Http::fake([
            '*/ECommerceWeb/Fawry/payments/charge' => Http::response([
                'statusCode' => 200,
                'referenceNumber' => '/cancel-fail',
                'orderStatus' => 'NEW',
            ], 200),
            '*/ECommerceWeb/Fawry/payments/status/v2*' => Http::response([
                'orderStatus' => 'NEW',
                'orderAmount' => 100,
                'fawryRefNumber' => '/cancel-fail',
            ], 200),
            '*/ECommerceWeb/api/orders/cancel-unpaid-order' => Http::response(['statusCode' => 9946], 500),
        ]);

        [$student, $course, $teacher] = $this->fawryCourse();
        Sanctum::actingAs($student);
        $checkout = $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'fawry',
            'phone' => '01012345678',
        ])->assertCreated();
        $paymentId = $checkout->json('data.payment.id');

        $request = PaymentRequest::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'course_purchase_id' => $checkout->json('data.purchase.id'),
            'status' => 'pending',
            'payment_method' => 'instapay',
            'raw_reference' => 'MANUAL-OPEN',
            'normalized_reference' => 'MANUALOPEN',
            'amount' => 100,
            'open_slot' => 'open',
        ]);

        Sanctum::actingAs($teacher);
        $this->postJson('/api/payment-requests/'.$request->id.'/approve')->assertStatus(422);
        $this->assertSame('pending', Payment::find($paymentId)->status);
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertFalse(app(\App\Services\EnrollmentService::class)->isEnrolledById($student->id, $course->fresh()));
    }

    public function test_manual_approval_stops_when_fawry_cancel_times_out(): void
    {
        Http::fake([
            '*/ECommerceWeb/Fawry/payments/charge' => Http::response([
                'statusCode' => 200,
                'referenceNumber' => '/cancel-timeout',
                'orderStatus' => 'NEW',
            ], 200),
            '*/ECommerceWeb/Fawry/payments/status/v2*' => Http::response([
                'orderStatus' => 'UNPAID',
                'orderAmount' => 100,
                'fawryRefNumber' => '/cancel-timeout',
            ], 200),
            '*/ECommerceWeb/api/orders/cancel-unpaid-order' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('timed out');
            },
        ]);

        [$student, $course, $teacher] = $this->fawryCourse();
        Sanctum::actingAs($student);
        $checkout = $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'fawry',
            'phone' => '01012345678',
        ])->assertCreated();

        $request = PaymentRequest::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'course_purchase_id' => $checkout->json('data.purchase.id'),
            'status' => 'pending',
            'payment_method' => 'instapay',
            'raw_reference' => 'MANUAL-TIMEOUT',
            'normalized_reference' => 'MANUALTIMEOUT',
            'amount' => 100,
            'open_slot' => 'open',
        ]);

        Sanctum::actingAs($teacher);
        $this->postJson('/api/payment-requests/'.$request->id.'/approve')->assertStatus(422);
        $this->assertSame('pending', Payment::find($checkout->json('data.payment.id'))->status);
        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_late_paid_webhook_after_cancel_needs_review_and_is_idempotent(): void
    {
        Http::fake([
            '*/ECommerceWeb/Fawry/payments/status/v2*' => Http::response([
                'orderStatus' => 'PAID',
                'orderAmount' => 100,
                'fawryRefNumber' => '/late-cancel',
                'paymentRefrenceNumber' => 'pay-late',
            ], 200),
        ]);

        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'fawry', 'price' => 100, 'slug' => 'late-cancel']);
        $purchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 100,
            'final_amount' => 100,
            'currency' => 'EGP',
            'payment_status' => 'pending',
            'payment_method' => 'fawry',
            'academic_year' => '2026/2027',
            'open_slot' => CoursePurchase::OPEN_SLOT,
        ]);
        $payment = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_purchase_id' => $purchase->id,
            'academic_year' => '2026/2027',
            'merchant_ref_num' => 'LATE-CANCEL-1',
            'gateway_reference' => '/late-cancel',
            'amount' => 100,
            'currency' => 'EGP',
            'status' => 'canceled',
            'open_slot' => null,
        ]);

        $payload = [
            'fawryRefNumber' => '/late-cancel',
            'merchantRefNumber' => $payment->merchant_ref_num,
            'paymentAmount' => 100,
            'orderAmount' => 100,
            'orderStatus' => 'PAID',
            'paymentMethod' => 'PAYATFAWRY',
            'paymentRefrenceNumber' => 'pay-late',
        ];
        $payload['messageSignature'] = hash('sha256', $payload['fawryRefNumber'].$payload['merchantRefNumber'].'100.00'.'100.00'.'PAID'.'PAYATFAWRY'.'pay-late'.'test-fawry-key');

        $this->postJson('/api/payments/fawry/webhook', $payload)->assertOk();
        $this->assertSame('paid_needs_review', $purchase->fresh()->payment_status);
        $this->assertFalse(app(\App\Services\EnrollmentService::class)->isEnrolledById($student->id, $course->fresh()));

        $this->postJson('/api/payments/fawry/webhook', $payload)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid_needs_review', $purchase->fresh()->payment_status);
        $this->assertSame(0, $course->enrollments()->where('user_id', $student->id)->count());
    }

    public function test_unrecovered_fawry_timeout_keeps_the_merchant_reference(): void
    {
        Http::fake([
            '*/ECommerceWeb/Fawry/payments/charge' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('timed out');
            },
            '*/ECommerceWeb/Fawry/payments/status/v2*' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('timed out');
            },
        ]);

        [$student, $course] = $this->fawryCourse();
        Sanctum::actingAs($student);
        $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'fawry',
            'phone' => '01012345678',
        ])->assertStatus(502);

        $payment = Payment::query()->where('user_id', $student->id)->where('course_id', $course->id)->first();
        $this->assertNotNull($payment);
        $this->assertSame('pending', $payment->status);
        $this->assertNotEmpty($payment->merchant_ref_num);
        $this->assertNull($payment->gateway_reference);
    }

    public function test_checkout_rejects_non_egp_courses(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $usd = Currency::query()->firstOrCreate(
            ['code' => 'USD'],
            ['name' => 'US Dollar', 'symbol' => '$', 'is_active' => true],
        );
        $course = $this->makeCourse($teacher, [
            'checkout_methods' => 'manual',
            'price' => 20,
            'currency_id' => $usd->id,
            'slug' => 'usd-course',
        ]);

        Sanctum::actingAs($student);
        $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'manual',
            'payment_method' => 'instapay',
            'reference' => 'USD-1',
        ])->assertStatus(422);
        $this->assertSame(0, CoursePurchase::query()->where('course_id', $course->id)->count());
    }

    /**
     * @return array{0: \App\Models\User, 1: \App\Models\Quiz}
     */
    private function enrolledQuiz(array $overrides = []): array
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $course->enrollments()->create([
            'user_id' => $student->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);
        $quiz = $this->makeQuiz($course, null, $overrides);

        return [$student, $quiz];
    }

    /**
     * @return array{0: \App\Models\User, 1: \App\Models\Lesson}
     */
    private function enrolledSelfHostedLesson(): array
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course, ['type' => 'video']);
        $course->enrollments()->create([
            'user_id' => $student->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($teacher);
        $this->post('/api/lessons/'.$lesson->id.'/video/self-hosted', [
            'file' => \Illuminate\Http\UploadedFile::fake()->create('lesson.mp4', 200, 'video/mp4'),
        ])->assertCreated();

        return [$student, $lesson->fresh()];
    }

    /**
     * @return array{0: \App\Models\User, 1: \App\Models\Course, 2: \App\Models\User}
     */
    private function fawryCourse(): array
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'both', 'price' => 100]);

        return [$student, $course, $teacher];
    }
}
