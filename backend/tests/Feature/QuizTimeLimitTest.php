<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class QuizTimeLimitTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $student;

    private Quiz $quiz;

    private QuizQuestion $question;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->freezeTime();
        $this->student = $this->makeUser('student');
        $course = $this->makeCourse($this->makeUser('teacher'), ['pricing_type' => 'free', 'price' => 0]);
        $course->enrollments()->create(['user_id' => $this->student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->quiz = $this->makeQuiz($course, null, ['max_attempts' => 1, 'time_limit_minutes' => 10]);
        $this->question = $this->quiz->questions()->create(['question' => 'Q', 'type' => 'fill_blank', 'points' => 10, 'order_index' => 1, 'settings' => ['answers' => ['yes']]]);
        $this->url = '/api/quizzes/'.$this->quiz->id;
        Sanctum::actingAs($this->student);
    }

    public function test_resume_reports_the_time_left(): void
    {
        $this->postJson($this->url.'/start')->assertCreated()->assertJsonPath('data.remaining_seconds', 600);
        $this->travel(4)->minutes();
        $this->postJson($this->url.'/start')->assertOk()->assertJsonPath('data.remaining_seconds', 360);
    }

    public function test_submit_just_after_the_deadline_is_accepted_even_when_empty(): void
    {
        $id = $this->postJson($this->url.'/start')->json('data.id');
        $this->travel(605)->seconds();

        $this->postJson($this->url.'/submit', ['attempt_id' => $id, 'answers' => []])->assertOk();
        $this->assertSame('completed', QuizAttempt::find($id)->status);
    }

    public function test_expired_attempt_counts_toward_the_limit(): void
    {
        $id = $this->postJson($this->url.'/start')->json('data.id');
        $this->travel(11)->minutes();

        $this->postJson($this->url.'/attempts/'.$id.'/autosave', ['answers' => [$this->question->id => 'yes']])->assertStatus(408);
        $this->postJson($this->url.'/submit', ['attempt_id' => $id, 'answers' => [$this->question->id => 'yes']])->assertStatus(408);
        $this->assertSame('timeout', QuizAttempt::find($id)->status);
        $this->postJson($this->url.'/start')->assertForbidden();
    }

    public function test_abandoned_attempt_counts_toward_the_limit(): void
    {
        $id = $this->postJson($this->url.'/start')->json('data.id');
        $this->postJson($this->url.'/attempts/'.$id.'/abandon')->assertOk();

        $this->postJson($this->url.'/start')->assertForbidden();
    }

    public function test_returning_after_expiry_grades_saved_answers(): void
    {
        $id = $this->postJson($this->url.'/start')->json('data.id');
        $this->postJson($this->url.'/attempts/'.$id.'/autosave', ['answers' => [$this->question->id => 'yes']])->assertOk();
        $this->travel(20)->minutes();

        $this->postJson($this->url.'/start')->assertStatus(409);

        $attempt = QuizAttempt::find($id);
        $this->assertSame('completed', $attempt->status);
        $this->assertEquals(100, $attempt->percentage);
        $this->assertSame(600, (int) $attempt->time_taken_seconds);
    }

    public function test_attempt_rate_limit_does_not_block_an_open_attempt(): void
    {
        $id = $this->postJson($this->url.'/start')->json('data.id');
        Cache::put('quiz_attempts_user_'.$this->student->id, 10, 3600);

        $this->postJson($this->url.'/start')->assertOk();
        $this->postJson($this->url.'/submit', ['attempt_id' => $id, 'answers' => [$this->question->id => 'yes']])->assertOk();
        $this->postJson($this->url.'/start')->assertStatus(429);
    }
}
