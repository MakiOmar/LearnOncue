<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\QuizAttempt;
use App\Models\SchoolType;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CatalogDeleteGuardTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->teacher = $this->makeUser('teacher');
        $this->student = $this->makeUser('student');
        $this->withHeader('Accept-Language', 'en');
    }

    public function test_course_delete_is_refused_for_each_protected_record(): void
    {
        Sanctum::actingAs($this->teacher);
        $base = ['user_id' => $this->student->id, 'academic_year' => '2026/2027'];

        $cases = [
            'enrollments' => fn (Course $c) => $c->enrollments()->create($base + ['status' => 'active', 'enrolled_at' => now()]),
            'purchases' => fn (Course $c) => CoursePurchase::create($base + ['course_id' => $c->id, 'purchase_type' => 'course', 'amount' => 10, 'final_amount' => 10, 'currency' => 'EGP', 'payment_status' => 'completed']),
            'payments' => fn (Course $c) => Payment::create($base + ['course_id' => $c->id, 'gateway' => 'fawry', 'merchant_ref_num' => 'guard-1', 'amount' => 10, 'currency' => 'EGP', 'status' => 'pending']),
            'payment requests' => fn (Course $c) => PaymentRequest::create($base + ['course_id' => $c->id, 'status' => 'pending', 'payment_method' => 'instapay', 'raw_reference' => 'G1', 'normalized_reference' => 'G1', 'amount' => 10]),
            'quiz attempts' => fn (Course $c) => QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $this->makeQuiz($c, $this->makeLesson($c), ['course_id' => null])->id, 'attempt_number' => 1, 'status' => 'completed', 'started_at' => now()]),
        ];

        foreach ($cases as $label => $create) {
            $course = $this->makeCourse($this->teacher);
            $record = $create($course);

            $message = $this->deleteJson('/api/courses/'.$course->id)->assertStatus(422)->json('message');

            $this->assertStringContainsString($label, $message);
            $this->assertModelExists($course);
            $this->assertModelExists($record);
        }
    }

    public function test_bulk_delete_removes_nothing_when_one_course_is_protected(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $free = $this->makeCourse($this->teacher);
        $used = $this->makeCourse($this->teacher);
        $used->enrollments()->create(['user_id' => $this->student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);

        $this->postJson('/api/courses/bulk-operations', ['action' => 'delete', 'course_ids' => [$free->id, $used->id]])->assertStatus(422);
        $this->assertModelExists($free);
        $this->assertModelExists($used);

        $this->postJson('/api/courses/bulk-operations', ['action' => 'delete', 'course_ids' => [$free->id]])
            ->assertOk()->assertJsonPath('data.affected_count', 1);
        $this->assertModelMissing($free);
    }

    public function test_quiz_delete_is_refused_when_attempts_exist(): void
    {
        Sanctum::actingAs($this->teacher);
        $course = $this->makeCourse($this->teacher);
        $used = $this->makeQuiz($course);
        $unused = $this->makeQuiz($course);
        $attempt = QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $used->id, 'attempt_number' => 1, 'status' => 'completed', 'started_at' => now()]);

        $message = $this->deleteJson('/api/quizzes/'.$used->id)->assertStatus(422)->json('message');
        $this->assertStringContainsString('quiz attempts', $message);
        $this->assertModelExists($used);
        $this->assertModelExists($attempt);

        $this->deleteJson('/api/quizzes/'.$unused->id)->assertOk();
        $this->assertModelMissing($unused);
    }

    public function test_lesson_delete_is_refused_for_attempts_and_purchases(): void
    {
        Sanctum::actingAs($this->teacher);
        $course = $this->makeCourse($this->teacher);
        $graded = $this->makeLesson($course);
        $attempt = QuizAttempt::create(['user_id' => $this->student->id, 'quiz_id' => $this->makeQuiz($course, $graded)->id, 'attempt_number' => 1, 'status' => 'completed', 'started_at' => now()]);
        $bought = $this->makeLesson($course);
        $purchase = CoursePurchase::create(['user_id' => $this->student->id, 'course_id' => $course->id, 'lesson_id' => $bought->id, 'purchase_type' => 'lesson', 'amount' => 10, 'final_amount' => 10, 'currency' => 'EGP', 'payment_status' => 'completed', 'academic_year' => '2026/2027']);
        $unused = $this->makeLesson($course);

        $message = $this->deleteJson('/api/lessons/'.$graded->id)->assertStatus(422)->json('message');
        $this->assertStringContainsString('quiz attempts', $message);
        $message = $this->deleteJson('/api/courses/'.$course->id.'/lessons/'.$bought->id)->assertStatus(422)->json('message');
        $this->assertStringContainsString('purchases', $message);
        $this->assertModelExists($attempt);
        $this->assertModelExists($purchase);

        $this->deleteJson('/api/lessons/'.$unused->id)->assertOk();
        $this->assertModelMissing($unused);
    }

    public function test_stage_delete_is_refused_when_it_would_cascade_to_courses(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $course = $this->makeCourse($this->teacher);

        $this->deleteJson('/api/educational-stages/'.$course->educational_stage_id)->assertStatus(422);
        $this->assertModelExists($course);

        $other = EducationalStage::create(['name' => 'Other', 'age_min' => 6, 'age_max' => 12, 'sort_order' => 9, 'is_active' => true, 'education_type' => 'k12']);
        $subject = Subject::forceCreate(['name' => 'Linked', 'code' => 'LINK-1', 'sort_order' => 1, 'is_active' => true, 'educational_stage_id' => $other->id]);
        $indirect = $this->makeCourse($this->teacher, ['subject_id' => $subject->id]);

        $this->deleteJson('/api/educational-stages/'.$other->id)->assertStatus(422);
        $this->assertModelExists($indirect);
        $this->assertModelExists($subject);
    }

    public function test_school_type_delete_is_refused_when_courses_use_it(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $type = SchoolType::create(['name' => 'Loose', 'category' => 'National', 'teaching_language' => 'Arabic', 'is_active' => true, 'sort_order' => 9]);
        $course = $this->makeCourse($this->teacher, ['school_type_id' => $type->id]);

        $this->deleteJson('/api/school-types/'.$type->id)->assertStatus(422);
        $this->assertModelExists($course);
    }

    public function test_path_delete_is_refused_when_its_subjects_have_courses(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $path = EducationalPath::create(['name' => 'Path', 'educational_stage_id' => $this->taxonomy()['stage']->id, 'path_type' => 'scientific', 'is_active' => true]);
        $subject = Subject::create(['name' => 'Path subject', 'code' => 'PATH-1', 'sort_order' => 1, 'is_active' => true, 'path_id' => $path->id]);
        $course = $this->makeCourse($this->teacher, ['subject_id' => $subject->id]);

        $this->deleteJson('/api/educational-paths/'.$path->id)->assertStatus(422);
        $this->assertModelExists($course);
    }
}
