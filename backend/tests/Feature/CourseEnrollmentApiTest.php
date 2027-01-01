<?php

namespace Tests\Feature;

use App\Models\CourseEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseEnrollmentApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_student_can_enroll_in_a_free_course_on_the_same_path(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);

        $this->postJson('/api/courses/'.$course->id.'/enroll')->assertUnauthorized();

        Sanctum::actingAs($student);
        $this->postJson('/api/courses/'.$course->id.'/enroll')
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user_id', $student->id)
            ->assertJsonPath('data.course_id', $course->id)
            ->assertJsonPath('data.status', 'active');

        $this->assertTrue(app(\App\Services\EnrollmentService::class)->isEnrolledById($student->id, $course->fresh()));

        $this->postJson('/api/courses/'.$course->id.'/enroll')
            ->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_enroll_rejects_paid_draft_and_out_of_scope_courses(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $paid = $this->makeCourse($teacher, ['pricing_type' => 'paid', 'price' => 100]);
        $draft = $this->makeCourse($teacher, [
            'pricing_type' => 'free',
            'price' => 0,
            'status' => 'draft',
            'published_at' => null,
        ]);

        Sanctum::actingAs($student);
        $this->postJson('/api/courses/'.$paid->id.'/enroll')->assertForbidden();
        $this->postJson('/api/courses/'.$draft->id.'/enroll')->assertStatus(422);
        $this->assertSame(0, CourseEnrollment::query()->count());
    }

    public function test_owner_can_list_enrolled_users_and_others_cannot(): void
    {
        $teacher = $this->makeUser('teacher');
        $otherTeacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'enrolled_at' => now(),
            'academic_year' => '2026/2027',
        ]);

        Sanctum::actingAs($student);
        $this->getJson('/api/courses/'.$course->id.'/enrolled-users')->assertForbidden();

        Sanctum::actingAs($otherTeacher);
        $this->getJson('/api/courses/'.$course->id.'/enrolled-users')->assertForbidden();

        Sanctum::actingAs($teacher);
        $this->getJson('/api/courses/'.$course->id.'/enrolled-users')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.data.0.user_id', $student->id)
            ->assertJsonPath('data.data.0.user.id', $student->id);
    }
}
