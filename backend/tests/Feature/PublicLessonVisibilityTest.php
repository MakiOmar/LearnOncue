<?php

namespace Tests\Feature;

use App\Models\CourseEnrollment;
use App\Models\CoursePurchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class PublicLessonVisibilityTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_guest_course_detail_hides_lesson_bodies_drafts_and_private_fields(): void
    {
        $teacher = $this->makeUser('teacher', ['email' => 'owner@example.com', 'phone' => '0100']);
        $course = $this->makeCourse($teacher, ['slug' => 'visible-course']);
        $this->makeLesson($course, [
            'content' => 'PAID-BODY',
            'video_url' => 'https://video.example/paid.mp4',
            'document_url' => 'https://docs.example/paid.pdf',
            'interactive_content' => 'INTERACTIVE',
            'attachments' => [['url' => 'https://files.example/a']],
        ]);
        $this->makeLesson($course, [
            'title' => 'مسودة',
            'status' => 'draft',
            'published_at' => null,
            'is_published' => false,
            'content' => 'DRAFT-BODY',
            'order_index' => 2,
        ]);
        $student = $this->makeUser('student');
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'progress_percentage' => 10,
        ]);

        foreach (['/api/courses/'.$course->id, '/api/courses/slug/'.$course->slug] as $url) {
            $response = $this->getJson($url)->assertOk();
            $payload = $response->json('data');
            $this->assertArrayNotHasKey('email', $payload['instructor']);
            $this->assertArrayNotHasKey('enrollments', $payload);
            $this->assertCount(1, $payload['lessons']);
            $this->assertArrayNotHasKey('content', $payload['lessons'][0]);
            $this->assertArrayNotHasKey('video_url', $payload['lessons'][0]);
            $this->assertStringNotContainsString('PAID-BODY', $response->getContent());
            $this->assertStringNotContainsString('DRAFT-BODY', $response->getContent());
        }
    }

    public function test_student_cannot_list_draft_or_foreign_lesson_bodies(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $draft = $this->makeLesson($course, [
            'status' => 'draft',
            'published_at' => null,
            'is_published' => false,
            'content' => 'DRAFT-SECRET',
        ]);
        $paid = $this->makeLesson($course, ['content' => 'PAID-SECRET', 'order_index' => 2]);

        Sanctum::actingAs($student);

        $index = $this->getJson('/api/lessons')->assertOk();
        $this->assertStringNotContainsString('DRAFT-SECRET', $index->getContent());
        $this->assertStringNotContainsString('PAID-SECRET', $index->getContent());

        $byCourse = $this->getJson('/api/lessons/by-course/'.$course->id)->assertOk();
        $this->assertStringNotContainsString('DRAFT-SECRET', $byCourse->getContent());
        $this->assertStringNotContainsString('PAID-SECRET', $byCourse->getContent());

        $this->getJson('/api/lessons/'.$draft->id)->assertStatus(404);
        $this->getJson('/api/lessons/'.$paid->id)->assertStatus(403);
        $this->getJson('/api/lessons/by-type/text')->assertOk()
            ->assertJsonMissing(['content' => 'PAID-SECRET']);
    }

    public function test_dashboard_publish_flag_makes_lesson_readable_when_allowed(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        Sanctum::actingAs($teacher);

        $created = $this->postJson('/api/courses/'.$course->id.'/lessons', [
            'translations' => ['ar' => ['title' => 'درس منشور', 'content' => 'FREE-BODY']],
            'type' => 'text',
            'is_published' => true,
            'is_preview' => true,
        ])->assertCreated();

        $lessonId = $created->json('data.id');
        $this->assertSame('published', $created->json('data.status'));
        $this->assertTrue((bool) $created->json('data.is_published'));

        $this->getJson('/api/lessons/'.$lessonId)->assertOk()
            ->assertJsonPath('data.content', 'FREE-BODY');
    }

    public function test_preview_requires_published_lesson_and_course(): void
    {
        $teacher = $this->makeUser('teacher');
        $published = $this->makeCourse($teacher);
        $draftCourse = $this->makeCourse($teacher, ['status' => 'draft', 'published_at' => null, 'slug' => 'draft-preview-course']);
        $draftPreview = $this->makeLesson($published, [
            'is_preview' => true,
            'status' => 'draft',
            'published_at' => null,
            'is_published' => false,
            'content' => 'DRAFT-PREVIEW',
        ]);
        $courseDraftPreview = $this->makeLesson($draftCourse, [
            'is_preview' => true,
            'content' => 'UNPUBLISHED-COURSE-PREVIEW',
        ]);

        $this->getJson('/api/lessons/'.$draftPreview->id)->assertStatus(404);
        $this->getJson('/api/lessons/'.$courseDraftPreview->id)->assertStatus(403);
    }

    public function test_simulated_refunds_are_disabled_for_students_and_admins(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $admin = $this->makeUser('admin');
        $course = $this->makeCourse($teacher);
        $enrollment = CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
        ]);
        $purchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 10,
            'final_amount' => 10,
            'payment_status' => 'completed',
            'purchased_at' => now(),
            'academic_year' => '2026/2027',
        ]);

        Sanctum::actingAs($student);
        $this->postJson('/api/payments/purchases/'.$purchase->id.'/refund', ['reason' => 'changed mind'])
            ->assertStatus(422);
        $this->assertSame('completed', $purchase->fresh()->payment_status);
        $this->assertSame('active', $enrollment->fresh()->status);

        Sanctum::actingAs($admin);
        $this->postJson('/api/payments/purchases/'.$purchase->id.'/refund', ['reason' => 'admin refund'])
            ->assertStatus(422);
        $this->assertSame('completed', $purchase->fresh()->payment_status);
        $this->assertSame('active', $enrollment->fresh()->status);
    }

    public function test_foreign_teacher_cannot_export_or_grade_another_quiz(): void
    {
        $owner = $this->makeUser('teacher');
        $other = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($owner);
        $quiz = $this->makeQuiz($course);

        Sanctum::actingAs($other);
        $this->getJson('/api/quizzes/'.$quiz->id.'/export-attempts')->assertStatus(403);
        $this->getJson('/api/quizzes/'.$quiz->id.'/grade-queue')->assertStatus(403);
        $this->getJson('/api/quizzes/'.$quiz->id.'/stats')->assertStatus(403);

        Sanctum::actingAs($student);
        $this->getJson('/api/quizzes/'.$quiz->id.'/stats')->assertStatus(403);
    }

    public function test_related_instructor_payload_omits_private_user_fields(): void
    {
        $teacher = $this->makeUser('teacher', [
            'email' => 'related-teacher@example.com',
            'phone' => '0111',
            'rejection_reason' => 'secret',
        ]);
        $course = $this->makeCourse($teacher);
        $this->makeCourse($teacher, ['slug' => 'related-course']);

        $response = $this->getJson('/api/courses/related?course_id='.$course->id.'&include=instructor')->assertOk();
        $instructor = $response->json('data.0.instructor');
        $this->assertIsArray($instructor);
        $this->assertArrayNotHasKey('email', $instructor);
        $this->assertArrayNotHasKey('phone', $instructor);
        $this->assertArrayNotHasKey('rejection_reason', $instructor);
    }
}
