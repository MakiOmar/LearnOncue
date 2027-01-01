<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class PaidLessonAccessTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $teacher;

    private Course $course;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->teacher = $this->makeUser('teacher');
        $this->course = $this->makeCourse($this->teacher, ['pricing_type' => 'paid', 'price' => 450]);
        $this->lesson = $this->makeLesson($this->course, [
            'type' => 'video',
            'is_free' => true,
            'is_preview' => false,
            'content' => 'LOCKED-BODY',
            'video_url' => 'https://video.example/locked.mp4',
        ]);
    }

    private function assertLocked(): void
    {
        $this->getJson("/api/lessons/{$this->lesson->id}")->assertForbidden();
        $this->getJson("/api/lessons/{$this->lesson->id}/playback")->assertForbidden();
        $this->getJson("/api/courses/slug/{$this->course->slug}")->assertOk()
            ->assertJsonPath('data.has_access', false)
            ->assertJsonPath('data.lessons.0.can_access', false);
    }

    private function assertOpen(): void
    {
        $this->getJson("/api/lessons/{$this->lesson->id}")->assertOk();
        $playback = $this->getJson("/api/lessons/{$this->lesson->id}/playback");
        if ($playback->status() === 409) {
            $this->postJson("/api/lessons/{$this->lesson->id}/playback/start", ['playback_session_id' => 'paid-access'])->assertOk();
            $playback = $this->getJson("/api/lessons/{$this->lesson->id}/playback?playback_session_id=paid-access");
        }
        $playback->assertOk();
        $this->getJson("/api/courses/{$this->course->id}")->assertOk()
            ->assertJsonPath('data.has_access', true)
            ->assertJsonPath('data.lessons.0.can_access', true);
    }

    public function test_legacy_free_flag_does_not_open_a_paid_lesson(): void
    {
        $quiz = $this->makeQuiz($this->course, $this->lesson);
        $this->assertLocked();
        $this->getJson("/api/quizzes/{$quiz->id}")->assertForbidden();

        Sanctum::actingAs($this->makeUser('student'));
        $this->assertLocked();
        $this->getJson("/api/lessons/{$this->lesson->id}/next")->assertForbidden();
        $this->getJson('/api/lessons')->assertOk()->assertJsonCount(0, 'data.data');
        $list = $this->getJson("/api/courses/{$this->course->id}/lessons")->assertOk()->getContent();
        $this->assertStringNotContainsString('LOCKED-BODY', $list);
        $this->assertStringNotContainsString('locked.mp4', $list);
    }

    public function test_access_opens_only_after_payment_approval(): void
    {
        $student = $this->makeUser('student');
        Sanctum::actingAs($student);
        $this->postJson("/api/courses/{$this->course->id}/enroll")->assertForbidden();
        $requestId = $this->postJson("/api/courses/{$this->course->id}/payment-requests", [
            'payment_method' => 'instapay', 'reference' => 'REF12345',
        ])->assertCreated()->json('data.id');
        $this->assertLocked();

        Sanctum::actingAs($this->teacher);
        $this->postJson("/api/payment-requests/{$requestId}/approve")->assertOk();

        Sanctum::actingAs($student);
        $this->assertOpen();
    }

    public function test_only_the_owner_and_admins_bypass_enrollment(): void
    {
        Sanctum::actingAs($this->makeUser('teacher'));
        $this->assertLocked();

        Sanctum::actingAs($this->teacher);
        $this->assertOpen();

        Sanctum::actingAs($this->makeUser('admin'));
        $this->assertOpen();
    }

    public function test_explicit_preview_stays_open(): void
    {
        $preview = $this->makeLesson($this->course, ['is_preview' => true, 'order_index' => 2]);

        $this->getJson("/api/lessons/{$preview->id}")->assertOk();
        $this->getJson("/api/courses/{$this->course->id}")->assertOk()
            ->assertJsonPath('data.has_access', false)
            ->assertJsonPath('data.lessons.0.can_access', false)
            ->assertJsonPath('data.lessons.1.can_access', true);
    }
}
