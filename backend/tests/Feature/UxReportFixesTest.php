<?php

namespace Tests\Feature;

use App\Models\CourseEnrollment;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class UxReportFixesTest extends TestCase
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

    public function test_course_detail_includes_instructor_course_count_and_lesson_minutes(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['slug' => 'counted-course', 'duration_hours' => 1]);
        $this->makeCourse($teacher, ['slug' => 'second-course']);
        $this->makeLesson($course, ['duration_minutes' => 5, 'order_index' => 1]);
        $this->makeLesson($course, ['duration_minutes' => 4, 'order_index' => 2, 'slug' => 'lesson-two']);

        $this->getJson('/api/courses/slug/counted-course')
            ->assertOk()
            ->assertJsonPath('data.instructor.courses_count', 2)
            ->assertJsonPath('data.lessons_duration_minutes', 9);
    }

    public function test_teacher_students_include_educational_stage(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($teacher);
        $this->getJson('/api/dashboard/teacher-students')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $student->id)
            ->assertJsonPath('data.data.0.educational_stage.id', $student->educational_stage_id);
    }

    public function test_teacher_subjects_include_enrolled_student_counts(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($teacher);
        $subjects = $this->getJson('/api/subjects?mine=1')->assertOk()->json('data');
        $subject = collect($subjects)->firstWhere('id', $course->subject_id);

        $this->assertNotNull($subject);
        $this->assertSame(1, $subject['students_count']);
    }
}
