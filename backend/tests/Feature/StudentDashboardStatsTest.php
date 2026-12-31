<?php

namespace Tests\Feature;

use App\Models\CourseEnrollment;
use App\Models\LessonProgress;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class StudentDashboardStatsTest extends TestCase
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

    public function test_completed_card_counts_finished_lessons_not_finished_courses(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $first = $this->makeLesson($course, ['order_index' => 1, 'duration_minutes' => 30]);
        $second = $this->makeLesson($course, ['order_index' => 2, 'slug' => 'lesson-two', 'duration_minutes' => 30]);
        $this->enroll($student->id, $course->id);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$first->id.'/complete')->assertOk();
        $this->postJson('/api/lessons/'.$second->id.'/complete')->assertOk();

        $this->getJson('/api/dashboard/student-stats')
            ->assertOk()
            ->assertJsonPath('data.enrollments', 1)
            ->assertJsonPath('data.completed', 2)
            ->assertJsonPath('data.hours', 1)
            ->assertJsonPath('data.score', 0);

        $this->assertSame('completed', CourseEnrollment::query()->where('user_id', $student->id)->value('status'));
    }

    public function test_completed_lessons_sum_across_courses_and_start_at_zero(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $fresh = $this->makeUser('student');

        Sanctum::actingAs($fresh);
        $this->getJson('/api/dashboard/student-stats')
            ->assertOk()
            ->assertJsonPath('data.completed', 0)
            ->assertJsonPath('data.hours', 0)
            ->assertJsonPath('data.score', 0);

        $courseA = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'course-a']);
        $courseB = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'course-b']);
        $lessonA = $this->makeLesson($courseA, ['duration_minutes' => 45]);
        $this->makeLesson($courseA, ['order_index' => 2, 'slug' => 'a-two', 'duration_minutes' => 45]);
        $this->makeLesson($courseA, ['order_index' => 3, 'slug' => 'a-three', 'duration_minutes' => 45]);
        $lessonB = $this->makeLesson($courseB, ['duration_minutes' => 45]);
        $this->makeLesson($courseB, ['order_index' => 2, 'slug' => 'b-two', 'duration_minutes' => 45]);
        $this->makeLesson($courseB, ['order_index' => 3, 'slug' => 'b-three', 'duration_minutes' => 45]);
        $this->enroll($student->id, $courseA->id);
        $this->enroll($student->id, $courseB->id);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$lessonA->id.'/complete')->assertOk();
        $this->postJson('/api/lessons/'.$lessonB->id.'/complete')->assertOk();

        $this->getJson('/api/dashboard/student-stats')
            ->assertOk()
            ->assertJsonPath('data.enrollments', 2)
            ->assertJsonPath('data.completed', 2)
            ->assertJsonPath('data.hours', 1.5);
    }

    public function test_empty_completed_course_contributes_zero_lessons(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $enrollment = $this->enroll($student->id, $course->id);
        $enrollment->updateProgress();

        Sanctum::actingAs($student);
        $this->getJson('/api/dashboard/student-stats')
            ->assertOk()
            ->assertJsonPath('data.completed', 0)
            ->assertJsonPath('data.hours', 0);

        $this->assertSame('completed', $enrollment->fresh()->status);
        $this->assertSame(0, (int) $enrollment->fresh()->lessons_completed);
    }

    public function test_hours_ignore_lessons_without_duration_and_score_averages_latest_completed_quizzes(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $courseA = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'hours-a']);
        $courseB = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'hours-b']);
        $lessonA = $this->makeLesson($courseA, ['duration_minutes' => 0]);
        $lessonB = $this->makeLesson($courseB, ['duration_minutes' => 60]);
        $this->enroll($student->id, $courseA->id);
        $this->enroll($student->id, $courseB->id);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$lessonA->id.'/complete')->assertOk();
        $this->postJson('/api/lessons/'.$lessonB->id.'/complete')->assertOk();

        $quizA = $this->makeQuiz($courseA);
        $quizB = $this->makeQuiz($courseB);
        $this->attempt($student->id, $quizA->id, 40, 'completed', 1);
        $this->attempt($student->id, $quizA->id, 10, 'in_progress', 2);
        $this->attempt($student->id, $quizA->id, 70, 'completed', 3);
        $this->attempt($student->id, $quizB->id, 90, 'completed', 1);

        $this->getJson('/api/dashboard/student-stats')
            ->assertOk()
            ->assertJsonPath('data.completed', 2)
            ->assertJsonPath('data.hours', 1)
            ->assertJsonPath('data.score', 80);

        $progress = $this->getJson('/api/dashboard/student-progress')->assertOk();
        $this->assertSame(2, $progress->json('data.completed'));
        $this->assertEquals(1, $progress->json('data.hours'));
        $this->assertEquals(80, $progress->json('data.score'));
        $this->assertNotEmpty($progress->json('data.subjects'));
    }

    public function test_previous_year_enrolments_and_unrelated_quizzes_are_excluded(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $current = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'current-year']);
        $previous = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'previous-year']);
        $other = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'other-course']);
        $currentLesson = $this->makeLesson($current, ['duration_minutes' => 30]);
        $previousLesson = $this->makeLesson($previous, ['duration_minutes' => 120]);
        $this->enroll($student->id, $current->id);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $previous->id,
            'status' => 'active',
            'academic_year' => '2025/2026',
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$currentLesson->id.'/complete')->assertOk();
        LessonProgress::create([
            'user_id' => $student->id,
            'lesson_id' => $previousLesson->id,
            'status' => 'completed',
            'progress_percentage' => 100,
            'completed_at' => now(),
        ]);
        CourseEnrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $previous->id)
            ->update(['lessons_completed' => 1, 'total_lessons' => 1, 'status' => 'completed']);

        $orphan = Quiz::create([
            'title' => 'Orphan quiz',
            'type' => 'practice',
            'status' => 'published',
            'published_at' => now(),
            'passing_score' => 60,
            'max_attempts' => 2,
        ]);
        $otherQuiz = $this->makeQuiz($other);
        $this->attempt($student->id, $orphan->id, 100, 'completed', 1);
        $this->attempt($student->id, $otherQuiz->id, 100, 'completed', 1);

        $this->getJson('/api/dashboard/student-stats')
            ->assertOk()
            ->assertJsonPath('data.enrollments', 1)
            ->assertJsonPath('data.completed', 1)
            ->assertJsonPath('data.hours', 0.5)
            ->assertJsonPath('data.score', 0);
    }

    public function test_teacher_cannot_read_student_stats(): void
    {
        Sanctum::actingAs($this->makeUser('teacher'));
        $this->getJson('/api/dashboard/student-stats')->assertForbidden();
        $this->getJson('/api/dashboard/student-progress')->assertForbidden();
    }

    private function enroll(int $userId, int $courseId): CourseEnrollment
    {
        return CourseEnrollment::create([
            'user_id' => $userId,
            'course_id' => $courseId,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);
    }

    private function attempt(int $userId, int $quizId, float $percentage, string $status, int $number): void
    {
        QuizAttempt::create([
            'user_id' => $userId,
            'quiz_id' => $quizId,
            'attempt_number' => $number,
            'percentage' => $percentage,
            'score' => $percentage,
            'status' => $status,
            'started_at' => now()->subMinutes(10),
            'completed_at' => $status === 'completed' ? now() : null,
        ]);
    }
}
