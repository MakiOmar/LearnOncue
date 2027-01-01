<?php

namespace Tests\Feature;

use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class QuizQuestionEditorTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_manager_question_list_is_complete_and_unshuffled(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $quiz = $this->makeQuiz($course, null, [
            'shuffle_questions' => true,
            'settings' => ['question_pool_count' => 1],
        ]);

        $first = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'السؤال الأول',
            'type' => 'multiple_choice',
            'points' => 1,
            'order_index' => 1,
        ]);
        $second = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'السؤال الثاني',
            'type' => 'multiple_choice',
            'points' => 1,
            'order_index' => 2,
        ]);
        $third = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'السؤال الثالث',
            'type' => 'multiple_choice',
            'points' => 1,
            'order_index' => 3,
        ]);

        Sanctum::actingAs($teacher);
        $manager = $this->getJson('/api/quizzes/'.$quiz->id.'/questions')->assertOk();
        $this->assertSame(
            [$first->id, $second->id, $third->id],
            collect($manager->json('data'))->pluck('id')->all(),
        );

        Sanctum::actingAs($student);
        $taken = $this->getJson('/api/quizzes/'.$quiz->id.'/take')->assertOk();
        $this->assertCount(1, $taken->json('data'));
    }

    public function test_updating_a_question_keeps_existing_option_ids(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $quiz = $this->makeQuiz($course);
        Sanctum::actingAs($teacher);

        $created = $this->postJson('/api/quizzes/'.$quiz->id.'/questions', [
            'translations' => ['ar' => ['question' => 'سؤال']],
            'type' => 'multiple_choice',
            'points' => 10,
            'order_index' => 1,
            'options' => [
                ['translations' => ['ar' => ['option_text' => 'أ']], 'is_correct' => true, 'order_index' => 1],
                ['translations' => ['ar' => ['option_text' => 'ب']], 'is_correct' => false, 'order_index' => 2],
            ],
        ])->assertCreated();

        $questionId = $created->json('data.id');
        $keptId = $created->json('data.options.0.id');
        $removedId = $created->json('data.options.1.id');

        $updated = $this->putJson('/api/quiz-questions/'.$questionId, [
            'translations' => ['ar' => ['question' => 'سؤال محدث']],
            'type' => 'multiple_choice',
            'points' => 10,
            'order_index' => 1,
            'options' => [
                [
                    'id' => $keptId,
                    'translations' => ['ar' => ['option_text' => 'أ محدث']],
                    'is_correct' => true,
                    'order_index' => 1,
                ],
                [
                    'translations' => ['ar' => ['option_text' => 'ج']],
                    'is_correct' => false,
                    'order_index' => 2,
                ],
            ],
        ])->assertOk();

        $this->assertSame($keptId, $updated->json('data.options.0.id'));
        $this->assertNull(QuizOption::find($removedId));
        $this->assertCount(2, $updated->json('data.options'));
        $this->assertNotSame($removedId, $updated->json('data.options.1.id'));
    }

    public function test_updating_a_question_rejects_an_option_from_another_question(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $quiz = $this->makeQuiz($course);
        Sanctum::actingAs($teacher);

        $first = $this->postJson('/api/quizzes/'.$quiz->id.'/questions', [
            'translations' => ['ar' => ['question' => 'الأول']],
            'type' => 'true_false',
            'points' => 5,
            'order_index' => 1,
            'options' => [
                ['translations' => ['ar' => ['option_text' => 'صح']], 'is_correct' => true, 'order_index' => 1],
            ],
        ])->assertCreated();
        $second = $this->postJson('/api/quizzes/'.$quiz->id.'/questions', [
            'translations' => ['ar' => ['question' => 'الثاني']],
            'type' => 'true_false',
            'points' => 5,
            'order_index' => 2,
            'options' => [
                ['translations' => ['ar' => ['option_text' => 'خطأ']], 'is_correct' => true, 'order_index' => 1],
            ],
        ])->assertCreated();

        $this->putJson('/api/quiz-questions/'.$first->json('data.id'), [
            'translations' => ['ar' => ['question' => 'الأول']],
            'type' => 'true_false',
            'points' => 5,
            'order_index' => 1,
            'options' => [
                [
                    'id' => $second->json('data.options.0.id'),
                    'translations' => ['ar' => ['option_text' => 'صح']],
                    'is_correct' => true,
                    'order_index' => 1,
                ],
            ],
        ])->assertStatus(422);

        $this->assertNotNull(QuizOption::find($first->json('data.options.0.id')));
        $this->assertNotNull(QuizOption::find($second->json('data.options.0.id')));
    }
}
