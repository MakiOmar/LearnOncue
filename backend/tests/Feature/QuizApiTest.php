<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class QuizApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_admin_list_keeps_the_envelope_pagination_and_quiz_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $this->makeQuiz($course);
        Sanctum::actingAs($this->makeUser('admin'));

        $response = $this->getJson('/api/quizzes')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'current_page',
                    'data' => [
                        [
                            'id',
                            'title',
                            'type',
                            'course_id',
                            'status',
                        ],
                    ],
                    'per_page',
                    'total',
                ],
            ]);

        $this->assertArrayNotHasKey('data', $response->json('data.data.0'));
        $this->assertArrayNotHasKey('meta', $response->json('data'));
    }

    public function test_manager_and_student_show_keep_quiz_keys_and_hide_correct_options_for_students(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $quiz = $this->makeQuiz($course);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'سؤال',
            'type' => 'multiple_choice',
            'points' => 1,
            'order_index' => 1,
        ]);
        QuizOption::create([
            'question_id' => $question->id,
            'option_text' => 'أ',
            'is_correct' => true,
            'order_index' => 1,
        ]);

        Sanctum::actingAs($teacher);
        $manager = $this->getJson('/api/quizzes/'.$quiz->id)->assertOk();
        $manager->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $quiz->id);
        $this->assertArrayHasKey('questions', $manager->json('data'));
        $this->assertArrayHasKey('is_correct', $manager->json('data.questions.0.options.0'));
        $this->assertArrayNotHasKey('data', $manager->json('data'));

        Sanctum::actingAs($student);
        $studentShow = $this->getJson('/api/quizzes/'.$quiz->id)->assertOk();
        $studentShow->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $quiz->id);
        $this->assertArrayNotHasKey('is_correct', $studentShow->json('data.questions.0.options.0'));
        $this->assertArrayNotHasKey('data', $studentShow->json('data'));
    }

    public function test_teacher_can_create_and_update_a_quiz_with_the_same_payload_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['status' => 'draft', 'published_at' => null]);
        Sanctum::actingAs($teacher);

        $created = $this->postJson('/api/courses/'.$course->id.'/quizzes', [
            'translations' => ['ar' => ['title' => 'اختبار قصير']],
            'type' => 'practice',
            'max_attempts' => 1,
            'passing_score' => 50,
        ])->assertCreated();

        $created->assertJsonPath('success', true)
            ->assertJsonPath('data.course_id', $course->id);
        $this->assertArrayHasKey('title', $created->json('data'));
        $this->assertArrayNotHasKey('data', $created->json('data'));

        $id = $created->json('data.id');
        $this->putJson('/api/quizzes/'.$id, [
            'translations' => ['ar' => ['title' => 'اختبار محدث']],
        ])->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.title', 'اختبار محدث');
    }
}
