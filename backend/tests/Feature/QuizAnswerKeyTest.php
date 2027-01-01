<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class QuizAnswerKeyTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->teacher = $this->makeUser('teacher');
        $this->student = $this->makeUser('student');
        $course = $this->makeCourse($this->teacher, ['pricing_type' => 'free', 'price' => 0]);
        $course->enrollments()->create(['user_id' => $this->student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->quiz = $this->makeQuiz($course, null, ['shuffle_questions' => false]);
    }

    public function test_student_payloads_hide_every_answer_key(): void
    {
        $this->question('fill_blank', ['answers' => ['SECRET-A'], 'section' => 'One', 'solution' => 'SECRET-B'], [['SECRET-C', null]]);
        $this->question('matching', [], [['L1', 'R1'], ['L2', 'R2'], ['L3', 'R2']]);
        $ordering = $this->question('ordering', [], [['first', null], ['second', null]]);
        $this->question('multiple_choice', [], [['opt', 'SECRET-D']]);

        Sanctum::actingAs($this->student);
        $base = '/api/quizzes/'.$this->quiz->id;
        foreach ([[$base, 'data.questions'], [$base.'/take', 'data'], [$base.'/questions', 'data']] as [$url, $path]) {
            $response = $this->getJson($url)->assertOk();
            $this->assertStringNotContainsString('SECRET', $response->getContent());
            $this->assertStringNotContainsString('is_correct', $response->getContent());

            [$fill, $match, $order] = $response->json($path);
            $this->assertSame(['section' => 'One'], $fill['settings']);
            $this->assertEqualsCanonicalizing(['R1', 'R2'], $match['match_targets']);
            $this->assertArrayNotHasKey('explanation', $match['options'][0]);
            $this->assertSame($ordering->options->pluck('id')->reverse()->values()->all(), array_column($order['options'], 'id'));
            $this->assertSame([1, 2], array_column($order['options'], 'order_index'));
        }

        Sanctum::actingAs($this->teacher);
        $this->assertStringContainsString('SECRET-A', $this->getJson($base)->assertOk()->getContent());
    }

    public function test_matching_answers_from_the_presented_translation_score(): void
    {
        $question = $this->question('drag_drop', [], [['L1', 'R1'], ['L2', 'R2']]);
        foreach ($question->options as $option) {
            $option->translations()->update(['option_text' => 'T'.$option->option_text, 'explanation' => 'T'.$option->explanation]);
        }

        Sanctum::actingAs($this->student);
        $attemptId = $this->postJson('/api/quizzes/'.$this->quiz->id.'/start')->assertCreated()->json('data.id');
        $shown = $this->getJson('/api/quizzes/'.$this->quiz->id.'/take')->assertOk()->json('data.0');
        $this->assertEqualsCanonicalizing(['TR1', 'TR2'], $shown['match_targets']);

        $this->postJson('/api/quizzes/'.$this->quiz->id.'/submit', [
            'attempt_id' => $attemptId,
            'answers' => [$question->id => ['TL1' => 'TR1', 'TL2' => 'TR2']],
        ])->assertOk()->assertJsonPath('data.score_data.percentage', 100);

        $this->assertEquals(5, $question->calculateScore(['L1' => 'R1', 'TL1' => 'TR1']));
    }

    public function test_results_hide_the_answer_key_when_review_disallows_it(): void
    {
        $this->quiz->update(['allow_review' => true, 'show_correct_answers' => false, 'show_explanations' => false]);
        $question = $this->question('fill_blank', ['answers' => ['SECRET-A']], []);
        $attempt = QuizAttempt::create([
            'user_id' => $this->student->id, 'quiz_id' => $this->quiz->id, 'attempt_number' => 1,
            'status' => 'completed', 'started_at' => now(), 'completed_at' => now(),
            'results' => [$question->id => ['is_correct' => false, 'explanation' => 'SECRET-WHY']],
        ]);

        Sanctum::actingAs($this->student);
        $response = $this->getJson('/api/quizzes/'.$this->quiz->id.'/results?attempt_id='.$attempt->id)->assertOk();
        $this->assertStringNotContainsString('SECRET', json_encode($response->json('data.detailed_results')));
    }

    private function question(string $type, array $settings, array $options): QuizQuestion
    {
        $question = QuizQuestion::create([
            'quiz_id' => $this->quiz->id, 'question' => 'Q '.$type, 'type' => $type, 'points' => 10,
            'explanation' => 'SECRET-WHY', 'settings' => $settings, 'order_index' => $this->quiz->questions()->count() + 1,
        ]);
        $fields = ['question' => $question->question, 'explanation' => 'SECRET-WHY'];
        $this->withTranslations($question, $fields, $fields);

        foreach ($options as $i => [$text, $explanation]) {
            $option = $question->options()->create(['option_text' => $text, 'explanation' => $explanation, 'is_correct' => true, 'order_index' => $i + 1]);
            $fields = ['option_text' => $text, 'explanation' => $explanation];
            $this->withTranslations($option, $fields, $fields);
        }

        return $question->load('options');
    }
}
