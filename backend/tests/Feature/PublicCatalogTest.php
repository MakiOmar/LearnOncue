<?php

namespace Tests\Feature;

use App\Models\CourseEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class PublicCatalogTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_home_stats_and_approved_teachers_are_public_and_private_data_is_hidden(): void
    {
        $this->seedWorld();
        $approved = $this->makeUser('teacher', [
            'name' => 'معلم ظاهر',
            'email' => 'visible-teacher@test.com',
            'phone' => '01000000000',
            'approval_status' => 'approved',
        ]);
        $pending = $this->makeUser('teacher', [
            'name' => 'معلم معلّق',
            'email' => 'pending-teacher@test.com',
            'approval_status' => 'pending',
        ]);
        $student = $this->makeUser('student', ['email' => 'catalog-student@test.com']);
        $course = $this->makeCourse($approved, ['title' => 'دورة منشورة', 'slug' => 'published-course']);
        $this->makeLesson($course);
        $this->makeCourse($pending, ['title' => 'مسودة', 'slug' => 'pending-course', 'status' => 'draft']);
        CourseEnrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'progress_percentage' => 0,
            'lessons_completed' => 0,
            'total_lessons' => 1,
        ]);

        $home = $this->getJson('/api/public/home')->assertOk()->json('data');
        $this->assertGreaterThanOrEqual(1, $home['teachers']);
        $this->assertGreaterThanOrEqual(1, $home['courses']);
        $this->assertGreaterThanOrEqual(1, $home['lessons']);
        $this->assertGreaterThanOrEqual(1, $home['students']);

        $teachers = $this->getJson('/api/teachers')->assertOk()->json('data');
        $visible = collect($teachers)->firstWhere('name', 'معلم ظاهر');
        $this->assertNotNull($visible);
        $this->assertSame(1, $visible['courses_count']);
        $this->assertSame(1, $visible['students_count']);
        $this->assertArrayNotHasKey('email', $visible);
        $this->assertArrayNotHasKey('phone', $visible);
        $this->assertNull(collect($teachers)->firstWhere('name', 'معلم معلّق'));
        $this->assertStringNotContainsString('visible-teacher@test.com', json_encode($teachers));
        $this->assertStringNotContainsString('01000000000', json_encode($teachers));
    }
}
