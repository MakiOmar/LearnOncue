<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentReceiptJob;
use App\Mail\PlainTextMail;
use App\Models\CourseEnrollment;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class ProgressAndNotifyTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        SiteSetting::query()->updateOrCreate(
            ['key' => 'current_academic_year'],
            ['value' => '2026/2027'],
        );
    }

    public function test_completing_lessons_updates_enrollment_progress(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student', ['email_verified_at' => null]);
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $first = $this->makeLesson($course, ['order_index' => 1]);
        $second = $this->makeLesson($course, ['order_index' => 2, 'slug' => 'lesson-two']);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
            'total_lessons' => 2,
        ]);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$first->id.'/complete')
            ->assertOk()
            ->assertJsonPath('data.enrollment.lessons_completed', 1)
            ->assertJsonPath('data.enrollment.progress_percentage', '50.00');

        $enrolled = $this->getJson('/api/courses/enrolled')->assertOk();
        $this->assertEquals(50, (float) $enrolled->json('data.data.0.progress_percentage'));

        Sanctum::actingAs($teacher);
        $this->getJson('/api/dashboard/teacher-students')
            ->assertOk()
            ->assertJsonPath('data.data.0.enrollment_status', 'active')
            ->assertJsonPath('data.data.0.lessons_completed', 1)
            ->assertJsonPath('data.data.0.enrollments.0.course_id', $course->id);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$second->id.'/complete')
            ->assertOk()
            ->assertJsonPath('data.enrollment.lessons_completed', 2)
            ->assertJsonPath('data.enrollment.progress_percentage', '100.00');
    }

    public function test_manual_approval_dispatches_receipt_and_marks_unopened_access(): void
    {
        Bus::fake([SendPaymentReceiptJob::class]);
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'manual']);

        Sanctum::actingAs($student);
        $created = $this->postJson('/api/courses/'.$course->id.'/payment-requests', [
            'payment_method' => 'instapay',
            'reference' => 'APPROVE-1',
        ])->assertCreated();

        Sanctum::actingAs($teacher);
        $this->postJson('/api/payment-requests/'.$created->json('data.id').'/approve')->assertOk();
        Bus::assertDispatched(SendPaymentReceiptJob::class);

        Sanctum::actingAs($student);
        $this->getJson('/api/courses/slug/'.$course->slug)
            ->assertOk()
            ->assertJsonPath('data.has_access', true)
            ->assertJsonPath('data.payment_approved_unopened', true);
        $this->getJson('/api/payments/purchase-history')
            ->assertOk()
            ->assertJsonPath('data.data.0.payment_approved_unopened', true);

        $freeCourse = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'free-course']);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $freeCourse->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);
        $this->getJson('/api/courses/slug/'.$freeCourse->slug)
            ->assertOk()
            ->assertJsonPath('data.payment_approved_unopened', false);
    }

    public function test_admin_notify_sends_email_and_rejects_in_app_only(): void
    {
        Mail::fake();
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');

        Sanctum::actingAs($admin);
        $this->postJson('/api/users/'.$student->id.'/notify', [
            'subject' => 'Course update',
            'message' => 'Your payment was approved.',
            'type' => 'email',
        ])->assertOk();

        Mail::assertQueued(PlainTextMail::class);

        $this->postJson('/api/users/'.$student->id.'/notify', [
            'subject' => 'Course update',
            'message' => 'Your payment was approved.',
            'type' => 'notification',
        ])->assertStatus(422);
    }
}
