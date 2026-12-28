<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class VendorIsolationTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_teacher_cannot_write_shared_subjects(): void
    {
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/subjects', [
            'translations' => [
                'ar' => ['name' => 'فيزياء'],
                'en' => ['name' => 'Physics'],
            ],
        ])->assertForbidden();
    }

    public function test_teacher_cannot_feature_a_course_or_reassign_it(): void
    {
        $teacher = $this->makeUser('teacher');
        $other = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['is_featured' => false]);
        Sanctum::actingAs($teacher);

        $this->putJson('/api/courses/'.$course->id, [
            'is_featured' => true,
            'instructor_id' => $other->id,
        ])->assertOk();

        $course->refresh();
        $this->assertFalse((bool) $course->is_featured);
        $this->assertSame($teacher->id, (int) $course->instructor_id);
    }

    public function test_admin_cannot_assign_a_course_to_a_student(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        Sanctum::actingAs($admin);
        $payload = $this->coursePayload($student, ['instructor_id' => $student->id]);

        $this->postJson('/api/courses', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('instructor_id');
    }

    public function test_content_rejects_school_id(): void
    {
        $tax = $this->taxonomy();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/content', [
            'translations' => ['ar' => ['title' => 'محتوى']],
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'school_id' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('school_id');
    }

    public function test_subject_delete_does_not_cascade_courses(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson('/api/subjects/'.$course->subject_id)->assertStatus(422);
        $this->assertNotNull(Course::find($course->id));
    }

    public function test_foreign_teacher_cannot_update_another_course(): void
    {
        $owner = $this->makeUser('teacher');
        $course = $this->makeCourse($owner);
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->putJson('/api/courses/'.$course->id, ['title' => 'Stolen'])->assertForbidden();
    }
}
