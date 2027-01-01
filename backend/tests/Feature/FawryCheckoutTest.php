<?php

namespace Tests\Feature;

use App\Models\CoursePurchase;
use App\Models\Level;
use App\Models\Payment;
use App\Services\Payments\FawryPayAtFawryGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class FawryCheckoutTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_course_show_hides_paid_bodies_and_refund_is_disabled(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $this->makeLesson($course, ['content' => 'SECRET BODY', 'video_url' => 'https://cdn.test/video.mp4']);

        $show = $this->getJson('/api/courses/slug/'.$course->slug)->assertOk();
        $lesson = $show->json('data.lessons.0');
        $this->assertArrayNotHasKey('content', $lesson);
        $this->assertArrayNotHasKey('video_url', $lesson);
        $this->assertArrayNotHasKey('email', $show->json('data.instructor') ?? []);

        $purchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 100,
            'final_amount' => 100,
            'currency' => 'EGP',
            'payment_status' => 'completed',
            'payment_method' => 'fawry',
            'academic_year' => '2026/2027',
        ]);
        Sanctum::actingAs($student);
        $this->postJson('/api/payments/purchases/'.$purchase->id.'/refund', ['reason' => 'changed mind'])->assertStatus(422);
        $list = $this->getJson('/api/lessons')->assertOk()->getContent();
        $this->assertStringNotContainsString('SECRET BODY', $list);
    }

    public function test_student_catalog_is_level_scoped_and_level_locks(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $tax = $this->taxonomy();
        $otherLevel = Level::create([
            'name' => 'Level 2',
            'name_ar' => 'المستوى 2',
            'name_en' => 'Level 2',
            'educational_stage_id' => $tax['stage']->id,
            'level_number' => 2,
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $mine = $this->makeCourse($teacher, ['slug' => 'mine-course']);
        $other = $this->makeCourse($teacher, ['slug' => 'other-course', 'level_id' => $otherLevel->id]);

        $guestIds = collect($this->getJson('/api/courses')->json('data.data'))->pluck('id');
        $this->assertTrue($guestIds->contains($mine->id));
        $this->assertTrue($guestIds->contains($other->id));

        Sanctum::actingAs($student);
        $ids = collect($this->getJson('/api/courses')->json('data.data'))->pluck('id');
        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
        $this->getJson('/api/courses/slug/'.$other->slug)->assertStatus(404);
        $otherLesson = $this->makeLesson($other);
        $this->getJson('/api/lessons/'.$otherLesson->id)->assertStatus(403);

        $this->putJson('/api/auth/profile', [
            'educational_stage_id' => $tax['stage']->id,
            'level_id' => $otherLevel->id,
        ])->assertStatus(422);

        $this->getJson('/api/courses/slug/'.$other->slug)->assertStatus(404);

        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);
        $this->putJson('/api/users/'.$student->id, [
            'educational_stage_id' => $tax['stage']->id,
            'level_id' => $otherLevel->id,
        ])->assertOk();
        $this->assertSame($otherLevel->id, $student->fresh()->level_id);
    }

    public function test_fawry_checkout_reuse_webhook_and_late_paid_review(): void
    {
        Http::fake([
            '*/ECommerceWeb/Fawry/payments/charge' => Http::response([
                'statusCode' => 200,
                'referenceNumber' => '/850090916',
                'orderStatus' => 'NEW',
                'fawryFees' => 2,
            ], 200),
            '*/ECommerceWeb/Fawry/payments/status/v2*' => Http::response([
                'orderStatus' => 'PAID',
                'orderAmount' => 100,
                'paymentAmount' => 102,
                'fawryRefNumber' => '/850090916',
                'paymentRefrenceNumber' => 'pay-1',
            ], 200),
        ]);

        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'both', 'price' => 100]);
        Sanctum::actingAs($student);

        $first = $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'fawry',
            'phone' => '01012345678',
        ])->assertCreated();
        $paymentId = $first->json('data.payment.id');
        $this->assertSame('/850090916', $first->json('data.payment.gateway_reference'));

        $second = $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'fawry',
            'phone' => '01012345678',
        ])->assertCreated();
        $this->assertSame($paymentId, $second->json('data.payment.id'));

        $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'manual',
            'payment_method' => 'instapay',
            'reference' => 'INSTA-1',
        ])->assertStatus(409);

        $payment = Payment::find($paymentId);
        $gateway = app(FawryPayAtFawryGateway::class);
        $payload = [
            'fawryRefNumber' => '/850090916',
            'merchantRefNumber' => $payment->merchant_ref_num,
            'paymentAmount' => 102,
            'orderAmount' => 100,
            'orderStatus' => 'PAID',
            'paymentMethod' => 'PAYATFAWRY',
            'paymentRefrenceNumber' => 'pay-1',
        ];
        $payload['messageSignature'] = hash('sha256', $payload['fawryRefNumber'].$payload['merchantRefNumber'].'102.00'.'100.00'.'PAID'.'PAYATFAWRY'.'pay-1'.'test-fawry-key');

        $this->postJson('/api/payments/fawry/webhook', $payload)->assertOk();
        $this->assertTrue(app(\App\Services\EnrollmentService::class)->isEnrolledById($student->id, $course->fresh()));
        $this->postJson('/api/payments/fawry/webhook', $payload)->assertOk();
        $this->assertSame(1, $course->enrollments()->where('user_id', $student->id)->count());

        $this->postJson('/api/payments/fawry/webhook', array_merge($payload, ['orderAmount' => 1, 'messageSignature' => 'bad']))->assertOk();
    }

    public function test_fawry_timeout_recovers_from_status_v2(): void
    {
        Http::fake([
            '*/ECommerceWeb/Fawry/payments/charge' => function () {
                throw new \Illuminate\Http\Client\ConnectionException('timed out');
            },
            '*/ECommerceWeb/Fawry/payments/status/v2*' => Http::response([
                'orderStatus' => 'NEW',
                'orderAmount' => 100,
                'fawryRefNumber' => '/timeout-ref',
            ], 200),
        ]);

        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'fawry', 'price' => 100, 'slug' => 'timeout-course']);
        Sanctum::actingAs($student);

        $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'fawry',
            'phone' => '01012345678',
        ])->assertCreated()->assertJsonPath('data.payment.gateway_reference', '/timeout-ref');
    }

    public function test_late_paid_after_expiry_needs_review_and_teacher_method_gate(): void
    {
        Http::fake([
            '*/ECommerceWeb/Fawry/payments/status/v2*' => Http::response([
                'orderStatus' => 'PAID',
                'orderAmount' => 100,
                'fawryRefNumber' => '/1',
            ], 200),
        ]);

        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $manualOnly = $this->makeCourse($teacher, ['checkout_methods' => 'manual', 'slug' => 'manual-only']);
        Sanctum::actingAs($student);
        $this->postJson('/api/courses/'.$manualOnly->id.'/checkout', ['method' => 'fawry', 'phone' => '01012345678'])->assertStatus(422);

        $course = $this->makeCourse($teacher, ['checkout_methods' => 'fawry', 'slug' => 'fawry-course']);
        $purchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'amount' => 100,
            'final_amount' => 100,
            'currency' => 'EGP',
            'payment_status' => 'expired',
            'payment_method' => 'fawry',
            'academic_year' => '2026/2027',
            'open_slot' => null,
        ]);
        $payment = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_purchase_id' => $purchase->id,
            'academic_year' => '2026/2027',
            'merchant_ref_num' => 'LATE-1',
            'amount' => 100,
            'currency' => 'EGP',
            'status' => 'expired',
            'open_slot' => null,
        ]);

        $result = app(\App\Services\PaymentFulfilmentService::class)->confirmAndFulfil($payment);
        $this->assertSame('paid_needs_review', $result);
        $this->assertFalse(app(\App\Services\EnrollmentService::class)->isEnrolledById($student->id, $course->fresh()));
        $this->assertSame('paid_needs_review', $purchase->fresh()->payment_status);
    }

    public function test_year_access_completed_and_rollover_and_sessions(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $lesson = $this->makeLesson($course);
        $course->enrollments()->create([
            'user_id' => $student->id,
            'status' => 'completed',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);
        Sanctum::actingAs($student);
        $this->getJson('/api/lessons/'.$lesson->id)->assertOk();

        $course->enrollments()->where('user_id', $student->id)->update(['academic_year' => '2025/2026']);
        $this->getJson('/api/lessons/'.$lesson->id)->assertStatus(403);
        $course->enrollments()->where('user_id', $student->id)->update([
            'academic_year' => '2026/2027',
            'status' => 'active',
        ]);

        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);
        $rollover = $this->postJson('/api/admin/academic-year/start-next', ['confirm' => true])->assertOk();
        $this->assertSame('2027/2028', app(\App\Services\AcademicYearService::class)->current());
        (new \App\Jobs\ProcessAcademicYearRolloverJob($rollover->json('data.rollover.id')))->handle(
            app(\App\Services\AcademicYearService::class),
            app(\App\Services\EnrollmentService::class),
        );
        $this->assertSame('inactive', $course->enrollments()->where('user_id', $student->id)->value('status'));

        $this->app['auth']->forgetGuards();
        $loginA = $this->postJson('/api/auth/login', ['email' => $student->email, 'password' => 'password'])->assertOk();
        $tokenA = $loginA->json('data.token');
        $loginB = $this->postJson('/api/auth/login', ['email' => $student->email, 'password' => 'password'])->assertOk();
        $this->withToken($tokenA)->getJson('/api/auth/profile')->assertStatus(401);
        $this->withToken($loginB->json('data.token'))->getJson('/api/auth/profile')->assertOk();

        $teacherLoginA = $this->postJson('/api/auth/login', ['email' => $teacher->email, 'password' => 'password'])->assertOk();
        $this->postJson('/api/auth/login', ['email' => $teacher->email, 'password' => 'password'])->assertOk();
        $this->withToken($teacherLoginA->json('data.token'))->getJson('/api/auth/profile')->assertOk();
    }

    public function test_playback_lock_takeover_and_manual_approve_writes_purchase(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $other = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course, ['type' => 'video']);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'one'])->assertOk();
        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'two'])->assertStatus(409);
        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'two', 'takeover' => true])->assertOk();
        Sanctum::actingAs($other);
        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'two'])->assertStatus(403);

        $paid = $this->makeCourse($teacher, ['slug' => 'manual-paid', 'checkout_methods' => 'manual']);
        Sanctum::actingAs($other);
        $this->postJson('/api/courses/'.$paid->id.'/payment-requests', [
            'payment_method' => 'instapay',
            'reference' => 'MANUAL-1',
        ])->assertCreated();
        $requestId = \App\Models\PaymentRequest::where('user_id', $other->id)->value('id');
        Sanctum::actingAs($teacher);
        $this->postJson('/api/payment-requests/'.$requestId.'/approve')->assertOk();
        $this->assertDatabaseHas('course_purchases', [
            'user_id' => $other->id,
            'course_id' => $paid->id,
            'payment_status' => 'completed',
        ]);
    }
}
