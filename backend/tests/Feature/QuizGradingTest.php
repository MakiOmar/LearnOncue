<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\EducationalStage;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\SchoolType;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuizGradingTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $stage = EducationalStage::first();
        $schoolType = SchoolType::first();
        $subject = Subject::first();
        $level = Level::create([
            'name' => 'Level 1',
            'name_ar' => 'Level 1',
            'name_en' => 'Level 1',
            'educational_stage_id' => $stage->id,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $instructor = User::factory()->create(['role' => 'school_teacher']);
        $this->student = User::factory()->create([
            'role' => 'school_student',
            'educational_stage_id' => $stage->id,
            'level_id' => $level->id,
            'level_confirmed_year' => '2026/2027',
            'is_active' => true,
        ]);

        $course = Course::create([
            'title' => 'Test Course',
            'slug' => 'test-course-' . Str::random(6),
            'instructor_id' => $instructor->id,
            'educational_stage_id' => $stage->id,
            'school_type_id' => $schoolType->id,
            'level_id' => $level->id,
            'subject_id' => $subject->id,
            'pricing_type' => 'free',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $course->enrollments()->create([
            'user_id' => $this->student->id,
            'status' => 'active',
            'enrolled_at' => now(),
            'academic_year' => '2026/2027',
            'level_id' => $level->id,
        ]);

        $this->quiz = Quiz::create([
            'title' => 'Test Quiz',
            'course_id' => $course->id,
            'type' => 'practice',
            'status' => 'published',
            'published_at' => now(),
            'passing_score' => 60,
            'max_attempts' => 3,
        ]);

        $question = QuizQuestion::create([
            'quiz_id' => $this->quiz->id,
            'question' => 'What is 2+2?',
            'type' => 'multiple_choice',
            'points' => 10,
            'order_index' => 1,
        ]);

        QuizOption::create([
            'question_id' => $question->id,
            'option_text' => '4',
            'is_correct' => true,
            'order_index' => 1,
        ]);

        QuizOption::create([
            'question_id' => $question->id,
            'option_text' => '5',
            'is_correct' => false,
            'order_index' => 2,
        ]);
    }

    public function test_submit_persists_score(): void
    {
        Sanctum::actingAs($this->student);

        $this->quiz->load('questions.options');
        $question = $this->quiz->questions->first();
        $correctOption = $question->options->where('is_correct', true)->first();

        $startResponse = $this->postJson("/api/quizzes/{$this->quiz->id}/start");
        $startResponse->assertStatus(201);
        $attemptId = $startResponse->json('data.id');

        $submitResponse = $this->postJson("/api/quizzes/{$this->quiz->id}/submit", [
            'attempt_id' => $attemptId,
            'answers' => [
                (string) $question->id => $correctOption->id,
            ],
        ]);

        $submitResponse->assertStatus(200)
            ->assertJsonPath('data.score_data.percentage', 100);

        $attempt = QuizAttempt::find($attemptId);
        $this->assertEquals(10, (float) $attempt->score);
        $this->assertEquals(100, (float) $attempt->percentage);
        $this->assertEquals('completed', $attempt->status);
    }

    public function test_student_questions_hide_correct_answers(): void
    {
        Sanctum::actingAs($this->student);

        $response = $this->getJson("/api/quizzes/{$this->quiz->id}/take");
        $response->assertStatus(200);

        $options = $response->json('data.0.options');
        foreach ($options as $option) {
            $this->assertArrayNotHasKey('is_correct', $option);
        }
    }
}
