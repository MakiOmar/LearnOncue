<?php

namespace Tests\Feature;

use App\Models\CourseEnrollment;
use App\Models\LessonProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class LessonProgressApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_enrolled_student_can_read_and_update_progress_on_the_same_paths(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $lesson = $this->makeLesson($course);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($student);
        $this->getJson('/api/lessons/'.$lesson->id.'/progress')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', null);

        $this->postJson('/api/lessons/'.$lesson->id.'/progress', [
            'progress_percentage' => 40,
            'time_spent' => 12,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.progress.progress_percentage', '40.00');

        $this->getJson('/api/lessons/'.$lesson->id.'/progress')
            ->assertOk()
            ->assertJsonPath('data.progress_percentage', '40.00');

        $this->postJson('/api/lessons/'.$lesson->id.'/complete')
            ->assertOk()
            ->assertJsonPath('data.progress.status', 'completed')
            ->assertJsonPath('data.progress.progress_percentage', '100.00');
    }

    public function test_progress_update_rejects_invalid_input_and_unenrolled_students(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $lesson = $this->makeLesson($course);

        $this->postJson('/api/lessons/'.$lesson->id.'/progress', [
            'progress_percentage' => 50,
        ])->assertUnauthorized();

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$lesson->id.'/progress', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['progress_percentage']);
        $this->postJson('/api/lessons/'.$lesson->id.'/progress', [
            'progress_percentage' => 150,
        ])->assertStatus(422);
        $this->postJson('/api/lessons/'.$lesson->id.'/progress', [
            'progress_percentage' => 50,
        ])->assertForbidden();
        $this->postJson('/api/lessons/'.$lesson->id.'/complete')->assertForbidden();
        $this->assertSame(0, LessonProgress::query()->count());
    }

    public function test_admin_can_force_complete_and_others_cannot(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $admin = $this->makeUser('admin');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course);

        Sanctum::actingAs($teacher);
        $this->postJson('/api/lessons/'.$lesson->id.'/force-complete', [
            'user_id' => $student->id,
        ])->assertForbidden();

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$lesson->id.'/force-complete', [
            'user_id' => $student->id,
        ])->assertForbidden();

        Sanctum::actingAs($admin);
        $this->postJson('/api/lessons/'.$lesson->id.'/force-complete', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user_id']);
        $this->postJson('/api/lessons/'.$lesson->id.'/force-complete', [
            'user_id' => $student->id,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', null);

        $this->assertDatabaseHas('lesson_progress', [
            'user_id' => $student->id,
            'lesson_id' => $lesson->id,
            'status' => 'completed',
            'progress_percentage' => 100,
        ]);
    }
}
