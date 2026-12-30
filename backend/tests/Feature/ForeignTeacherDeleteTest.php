<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Policies\CoursePolicy;
use App\Services\LessonAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class ForeignTeacherDeleteTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_foreign_teacher_cannot_delete_another_vendors_course_lesson_quiz_or_content(): void
    {
        $owner = $this->makeUser('teacher');
        $intruder = $this->makeUser('teacher');
        $course = $this->makeCourse($owner);
        $lesson = $this->makeLesson($course);
        $quiz = $this->makeQuiz($course, $lesson);
        $tax = $this->taxonomy();
        $content = Content::create([
            'teacher_id' => $owner->id,
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'status' => 'published',
        ]);

        Sanctum::actingAs($intruder);

        $this->deleteJson('/api/courses/'.$course->id)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Access denied. You can only manage your own courses.');
        $this->assertDatabaseHas('courses', ['id' => $course->id]);

        $this->deleteJson('/api/courses/'.$course->id.'/lessons/'.$lesson->id)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Access denied. You can only manage your own courses.');
        $this->assertDatabaseHas('lessons', ['id' => $lesson->id]);

        $this->deleteJson('/api/quizzes/'.$quiz->id)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Access denied. You can only manage your own courses.');
        $this->assertDatabaseHas('quizzes', ['id' => $quiz->id]);

        $this->deleteJson('/api/content/'.$content->id)
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Access denied. You can only manage your own content.');
        $this->assertDatabaseHas('content', ['id' => $content->id]);
    }

    public function test_admin_delete_policy_matches_the_previous_manage_rule(): void
    {
        $teacher = $this->makeUser('teacher');
        $admin = $this->makeUser('admin');
        $course = $this->makeCourse($teacher);

        $this->assertTrue($admin->is_admin);
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(app(LessonAccessService::class)->canManageCourse($admin, $course));
        $this->assertTrue(app(CoursePolicy::class)->delete($admin, $course));

        Sanctum::actingAs($admin);
        $this->deleteJson('/api/courses/'.$course->id)
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }
}
