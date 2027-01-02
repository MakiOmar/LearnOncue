<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizAttemptAllowance;
use App\Models\User;
use App\Services\QuizAttemptLimitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class QuizAttemptAllowanceTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Course $course;

    private Quiz $quiz;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->freezeTime();
        $this->withHeader('Accept-Language', 'en');
        $this->teacher = $this->makeUser('teacher');
        $this->student = $this->makeUser('student');
        $this->course = $this->makeCourse($this->teacher, ['pricing_type' => 'free', 'price' => 0]);
        $this->course->enrollments()->create(['user_id' => $this->student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->quiz = $this->makeQuiz($this->course, null, ['max_attempts' => 1, 'time_limit_minutes' => 10]);
        $this->url = '/api/quizzes/'.$this->quiz->id;
        Sanctum::actingAs($this->student);
    }

    public function test_one_extra_attempt_allows_exactly_one_more_start(): void
    {
        $this->takeQuiz();
        $this->assertRefused();

        $this->grant(1)->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.attempts_used', 1)
            ->assertJsonPath('data.extra_attempts', 1)
            ->assertJsonPath('data.effective_limit', 2)
            ->assertJsonPath('data.remaining_attempts', 1)
            ->assertJsonPath('data.granted_by.name', $this->teacher->name);

        $this->takeQuiz();
        $this->assertRefused();
        $this->assertSame(1, (int) $this->quiz->fresh()->max_attempts);
    }

    public function test_allowance_applies_only_to_its_quiz_and_student(): void
    {
        $other = $this->makeQuiz($this->course, null, ['max_attempts' => 1]);
        $classmate = $this->makeUser('student');
        $this->course->enrollments()->create(['user_id' => $classmate->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->takeQuiz();
        $this->grant(2)->assertOk();

        $otherUrl = '/api/quizzes/'.$other->id;
        $this->getJson($otherUrl)->assertJsonPath('data.remaining_attempts', 1);
        $this->takeQuiz($otherUrl);
        $this->assertRefused($otherUrl);

        Sanctum::actingAs($classmate);
        $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', 1);
    }

    public function test_only_the_owning_teacher_and_admins_manage_allowances(): void
    {
        $this->takeQuiz();
        $admin = $this->makeUser('admin');

        foreach ([$this->makeUser('teacher'), $this->student] as $outsider) {
            Sanctum::actingAs($outsider);
            $this->getJson($this->url.'/attempt-allowances')->assertForbidden();
            $this->putJson($this->allowanceUrl(), ['extra_attempts' => 5])->assertForbidden();
        }
        $this->assertSame(0, QuizAttemptAllowance::count());

        $this->grant(1)->assertOk();
        $this->travel(5)->minutes();
        $this->grant(2, $admin)->assertOk();

        foreach ([$this->teacher, $admin] as $manager) {
            Sanctum::actingAs($manager);
            $this->getJson($this->url.'/attempt-allowances')->assertOk()
                ->assertJsonPath('data.unlimited', false)
                ->assertJsonPath('data.max_extra_attempts', QuizAttemptLimitService::MAX_EXTRA_ATTEMPTS)
                ->assertJsonPath('data.students.total', 1)
                ->assertJsonPath('data.students.data.0.id', $this->student->id)
                ->assertJsonPath('data.students.data.0.effective_limit', 3)
                ->assertJsonPath('data.students.data.0.granted_by.id', $admin->id)
                ->assertJsonPath('data.students.data.0.updated_at', now()->startOfSecond()->toJSON());
        }
    }

    public function test_allowance_must_be_a_bounded_non_negative_integer_for_a_listed_student(): void
    {
        $this->grant(1)->assertNotFound();
        $this->takeQuiz();

        foreach ([-1, 1.5, 'many', null, QuizAttemptLimitService::MAX_EXTRA_ATTEMPTS + 1] as $value) {
            $this->grant($value)->assertUnprocessable()->assertJsonValidationErrors('extra_attempts');
        }
        $this->assertSame(0, QuizAttemptAllowance::count());
    }

    public function test_lowering_below_used_attempts_keeps_them_and_floors_at_zero(): void
    {
        $this->takeQuiz();
        $this->grant(2)->assertOk();
        $this->takeQuiz();

        $this->grant(0)->assertOk()
            ->assertJsonPath('data.attempts_used', 2)
            ->assertJsonPath('data.effective_limit', 1)
            ->assertJsonPath('data.remaining_attempts', 0);

        $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', 0);
        $this->assertRefused();
        $this->assertSame(2, $this->quiz->attempts()->count());
    }

    public function test_changing_an_allowance_leaves_an_open_attempt_alone(): void
    {
        $this->takeQuiz();
        $this->grant(1)->assertOk();
        $id = $this->postJson($this->url.'/start')->assertCreated()->json('data.id');
        $before = QuizAttempt::find($id)->getAttributes();

        $this->grant(0)->assertOk()->assertJsonPath('data.remaining_attempts', 0);

        $this->assertSame($before, QuizAttempt::find($id)->getAttributes());
        $this->postJson($this->url.'/start')->assertOk()->assertJsonPath('data.id', $id);
        $this->postJson($this->url.'/submit', ['attempt_id' => $id, 'answers' => []])->assertOk();
        $this->assertRefused();
    }

    public function test_unlimited_quizzes_ignore_the_allowance(): void
    {
        $this->takeQuiz();
        $this->grant(1)->assertOk();
        $this->takeQuiz();

        foreach ([0, -1] as $max) {
            $this->quiz->update(['max_attempts' => $max]);

            $this->assertArrayHasKey('remaining_attempts', $this->getJson($this->url)->json('data'));
            $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', null);
            $this->takeQuiz();

            Sanctum::actingAs($this->teacher);
            $this->getJson($this->url.'/attempt-allowances')
                ->assertJsonPath('data.unlimited', true)
                ->assertJsonPath('data.students.data.0.effective_limit', null)
                ->assertJsonPath('data.students.data.0.remaining_attempts', null);
            Sanctum::actingAs($this->student);
        }
    }

    public function test_reset_deletes_attempts_and_keeps_the_allowance(): void
    {
        $this->takeQuiz();
        $this->grant(1)->assertOk();

        Sanctum::actingAs($this->teacher);
        $this->postJson($this->url.'/reset-attempts', ['user_id' => $this->student->id])->assertForbidden();

        Sanctum::actingAs($this->makeUser('admin'));
        $this->postJson($this->url.'/reset-attempts', ['user_id' => $this->student->id])->assertOk()
            ->assertJsonPath('message', __('messages.quiz_attempts_reset_successfully', [], 'en'))
            ->assertJsonPath('data', ['deleted_count' => 1, 'quiz_id' => $this->quiz->id]);
        $this->assertSame(0, $this->quiz->attempts()->count());
        $this->getJson($this->url.'/attempt-allowances')->assertJsonPath('data.students.data.0.effective_limit', 2);

        Sanctum::actingAs($this->student);
        $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', 2);
    }

    public function test_student_payload_matches_what_the_start_gate_allows(): void
    {
        $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', 1);
        $this->takeQuiz();
        $this->grant(2)->assertOk();

        $remaining = $this->getJson($this->url)->json('data.remaining_attempts');
        $this->assertSame(2, $remaining);
        for ($left = $remaining; $left > 0; $left--) {
            $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', $left);
            $this->takeQuiz();
        }

        $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', 0);
        $this->assertRefused();
    }

    public function test_expired_and_abandoned_attempts_still_count(): void
    {
        $this->postJson($this->url.'/start')->assertCreated();
        $this->travel(11)->minutes();
        $this->postJson($this->url.'/start')->assertStatus(409);
        $this->assertSame('timeout', $this->quiz->attempts()->value('status'));

        $this->grant(1)->assertOk()->assertJsonPath('data.attempts_used', 1);
        $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', 1);

        $id = $this->postJson($this->url.'/start')->assertCreated()->json('data.id');
        $this->postJson($this->url.'/attempts/'.$id.'/abandon')->assertOk();

        $this->getJson($this->url)->assertJsonPath('data.remaining_attempts', 0);
        $this->assertRefused();
    }

    public function test_list_query_count_does_not_grow_with_students(): void
    {
        $this->seedListedStudent();
        Sanctum::actingAs($this->teacher);
        $one = $this->queryCount();

        $this->seedListedStudent();
        $this->seedListedStudent();

        $this->assertSame($one, $this->queryCount());
    }

    private function seedListedStudent(): void
    {
        $student = $this->makeUser('student');
        QuizAttempt::create(['user_id' => $student->id, 'quiz_id' => $this->quiz->id, 'attempt_number' => 1, 'status' => 'completed', 'started_at' => now()]);
        QuizAttemptAllowance::create(['user_id' => $student->id, 'quiz_id' => $this->quiz->id, 'extra_attempts' => 1, 'granted_by' => $this->makeUser('admin')->id]);
    }

    private function queryCount(): int
    {
        $this->getJson($this->url.'/attempt-allowances')->assertOk();
        $this->app->forgetScopedInstances();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($this->url.'/attempt-allowances')->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    private function allowanceUrl(): string
    {
        return $this->url.'/attempt-allowances/'.$this->student->id;
    }

    private function grant(mixed $extra, ?User $by = null): TestResponse
    {
        Sanctum::actingAs($by ?? $this->teacher);
        $response = $this->putJson($this->allowanceUrl(), ['extra_attempts' => $extra]);
        Sanctum::actingAs($this->student);

        return $response;
    }

    private function takeQuiz(?string $url = null): void
    {
        $url ??= $this->url;
        $id = $this->postJson($url.'/start')->assertCreated()->json('data.id');
        $this->postJson($url.'/submit', ['attempt_id' => $id, 'answers' => []])->assertOk();
    }

    private function assertRefused(?string $url = null): void
    {
        $this->postJson(($url ?? $this->url).'/start')->assertForbidden()
            ->assertJsonPath('message', 'You have used all attempts for this quiz.');
    }
}
