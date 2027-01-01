<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseForceActionApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_admin_can_force_enroll_publish_and_feature_on_the_same_paths(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $admin = $this->makeUser('admin');
        $course = $this->makeCourse($teacher, [
            'status' => 'draft',
            'published_at' => null,
            'is_featured' => false,
            'pricing_type' => 'paid',
            'price' => 100,
        ]);

        Sanctum::actingAs($admin);
        $this->postJson('/api/courses/'.$course->id.'/force-enroll', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);

        $this->postJson('/api/courses/'.$course->id.'/force-enroll', [
            'user_id' => $student->id,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user_id', $student->id)
            ->assertJsonPath('data.course_id', $course->id);

        $this->postJson('/api/courses/'.$course->id.'/force-enroll', [
            'user_id' => $student->id,
        ])->assertStatus(400);

        $this->postJson('/api/courses/'.$course->id.'/force-publish')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'published');
        $this->assertSame('published', $course->fresh()->status);
        $this->assertNotNull($course->fresh()->published_at);

        $this->postJson('/api/courses/'.$course->id.'/force-feature', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['is_featured']);
        $this->postJson('/api/courses/'.$course->id.'/force-feature', [
            'is_featured' => true,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_featured', true);
        $this->assertTrue((bool) $course->fresh()->is_featured);
    }

    public function test_teachers_and_students_cannot_run_course_force_actions(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, [
            'status' => 'draft',
            'published_at' => null,
            'is_featured' => false,
        ]);

        Sanctum::actingAs($teacher);
        $this->postJson('/api/courses/'.$course->id.'/force-enroll', [
            'user_id' => $student->id,
        ])->assertForbidden();
        $this->postJson('/api/courses/'.$course->id.'/force-publish')->assertForbidden();
        $this->postJson('/api/courses/'.$course->id.'/force-feature', [
            'is_featured' => true,
        ])->assertForbidden();

        Sanctum::actingAs($student);
        $this->postJson('/api/courses/'.$course->id.'/force-enroll', [
            'user_id' => $student->id,
        ])->assertForbidden();
        $this->postJson('/api/courses/'.$course->id.'/force-publish')->assertForbidden();
        $this->postJson('/api/courses/'.$course->id.'/force-feature', [
            'is_featured' => true,
        ])->assertForbidden();

        $this->assertSame('draft', $course->fresh()->status);
        $this->assertFalse((bool) $course->fresh()->is_featured);
        $this->assertFalse(app(\App\Services\EnrollmentService::class)->isEnrolledById($student->id, $course->fresh()));
    }
}
