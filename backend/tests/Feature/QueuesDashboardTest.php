<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Currency;
use App\Models\PaymentRequest;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\QuizGradingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class QueuesDashboardTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->admin = $this->makeUser('admin');
        $this->teacher = $this->makeUser('teacher');
        Sanctum::actingAs($this->admin);
    }

    private function payment(Course $course, string $reference, array $overrides = []): PaymentRequest
    {
        return PaymentRequest::create(array_merge([
            'user_id' => $this->makeUser('student')->id,
            'course_id' => $course->id,
            'status' => 'pending',
            'payment_method' => 'instapay',
            'raw_reference' => $reference,
            'normalized_reference' => strtolower($reference),
            'amount' => 100,
            'notes' => 'Paid this morning',
        ], $overrides));
    }

    private function essayAttempt(Quiz $quiz, $completedAt): array
    {
        $question = QuizQuestion::create(['quiz_id' => $quiz->id, 'question' => 'Explain', 'type' => 'essay', 'points' => 10]);
        $grading = app(QuizGradingService::class);
        $answers = [$question->id => 'My answer'];
        $attempt = QuizAttempt::create(['user_id' => $this->makeUser('student')->id, 'quiz_id' => $quiz->id, 'status' => 'in_progress']);
        $attempt = $grading->completeAttempt($attempt, $answers, $grading->gradeAttempt($quiz->fresh(), $answers));
        $attempt->update(['completed_at' => $completedAt]);

        return [$attempt, $question];
    }

    public function test_teacher_review_requires_reason_and_supports_bulk(): void
    {
        $first = $this->makeUser('teacher', ['approval_status' => 'pending']);
        $second = $this->makeUser('teacher', ['approval_status' => 'pending']);

        $this->getJson('/api/users?role=teacher&approval_status=pending')->assertOk()->assertJsonPath('data.total', 2);
        $this->getJson('/api/users?role=teacher&sort_by=pending')->assertOk()->assertJsonPath('data.data.0.approval_status', 'pending');

        $this->postJson("/api/users/{$first->id}/reject-teacher")->assertStatus(422)->assertJsonValidationErrors('rejection_reason');
        $this->postJson('/api/users/bulk-review-teachers', ['action' => 'reject', 'user_ids' => [$first->id]])->assertStatus(422);

        $this->postJson('/api/users/bulk-review-teachers', ['action' => 'reject', 'user_ids' => [$first->id, $this->admin->id], 'rejection_reason' => 'Missing ID'])
            ->assertOk()->assertJsonPath('data.affected_count', 1);
        $this->assertSame('Missing ID', $first->fresh()->rejection_reason);
        $this->assertSame('approved', $this->admin->fresh()->approval_status);

        $this->postJson('/api/users/bulk-review-teachers', ['action' => 'approve', 'user_ids' => [$first->id, $second->id]])
            ->assertOk()->assertJsonPath('data.affected_count', 2);
        $this->assertSame('approved', $second->fresh()->approval_status);
        $this->assertNull($first->fresh()->rejection_reason);
    }

    public function test_payment_requests_filter_and_bulk_review(): void
    {
        $currency = Currency::create(['code' => 'EGP', 'name' => 'Egyptian pound', 'name_ar' => 'جنيه', 'symbol' => 'E£', 'is_default' => true]);
        $course = $this->makeCourse($this->teacher);
        $first = $this->payment($course, 'AAA111');
        $second = $this->payment($course, 'BBB222');
        $old = $this->payment($course, 'CCC333');
        $old->forceFill(['created_at' => now()->subDays(10)])->save();

        $this->getJson('/api/payment-requests?search=AAA')->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.currency_code', $currency->code);
        $this->getJson('/api/payment-requests?date_from='.now()->subDay()->toDateString())->assertOk()->assertJsonPath('data.total', 2);
        $this->getJson('/api/payment-requests?date_to='.now()->subDays(5)->toDateString())->assertOk()->assertJsonPath('data.total', 1);
        $this->getJson('/api/payment-requests?date_from=yesterday')->assertStatus(422);

        $this->postJson("/api/payment-requests/{$first->id}/reject")->assertStatus(422)->assertJsonValidationErrors('rejection_reason');
        $this->postJson("/api/payment-requests/{$first->id}/reject", ['rejection_reason' => 'Wrong amount'])->assertOk();
        $this->assertSame('Paid this morning', $first->fresh()->notes);
        $this->assertSame('Wrong amount', $first->fresh()->rejection_reason);

        $this->postJson('/api/payment-requests/bulk-review', ['action' => 'approve', 'ids' => [$first->id, $second->id]])
            ->assertOk()->assertJsonPath('data.affected_count', 1);
        $this->assertSame('rejected', $first->fresh()->status);
        $this->assertSame(1, $course->enrollments()->where('user_id', $second->user_id)->count());

        Sanctum::actingAs($this->makeUser('teacher'));
        $this->postJson('/api/payment-requests/bulk-review', ['action' => 'reject', 'ids' => [$old->id], 'rejection_reason' => 'No'])->assertForbidden();
    }

    public function test_essay_queue_spans_quizzes_and_grades(): void
    {
        $course = $this->makeCourse($this->teacher);
        $otherCourse = $this->makeCourse($this->makeUser('teacher'));
        [$newer] = $this->essayAttempt($this->makeQuiz($course), now());
        [$older, $question] = $this->essayAttempt($this->makeQuiz($otherCourse), now()->subDay());

        $this->getJson('/api/essay-queue?status=ungraded')->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.id', $older->id)
            ->assertJsonPath('data.data.0.quiz.course.id', $otherCourse->id);

        $this->postJson("/api/quiz-attempts/{$older->id}/grade-essay", ['question_id' => $question->id, 'points_earned' => 11])
            ->assertStatus(422)->assertJsonValidationErrors('points_earned');
        $this->postJson("/api/quiz-attempts/{$older->id}/grade-essay", ['question_id' => $question->id, 'points_earned' => 8, 'feedback' => 'Good'])->assertOk();

        $this->getJson('/api/essay-queue?status=graded')->assertOk()->assertJsonPath('data.data.0.id', $older->id);
        $this->getJson('/api/essay-queue?status=ungraded')->assertOk()->assertJsonPath('data.total', 1);

        Sanctum::actingAs($this->teacher);
        $this->getJson('/api/essay-queue')->assertOk()->assertJsonPath('data.total', 1)->assertJsonPath('data.data.0.id', $newer->id);
    }

    public function test_dashboard_stats_include_queues_and_trends(): void
    {
        $this->makeUser('teacher', ['approval_status' => 'pending']);
        $course = $this->makeCourse($this->teacher);
        $this->makeCourse($this->teacher, ['status' => 'draft', 'published_at' => null]);
        $payment = $this->payment($course, 'DDD444');
        $this->payment($course, 'EEE555');
        $this->postJson("/api/payment-requests/{$payment->id}/approve")->assertOk();
        $this->essayAttempt($this->makeQuiz($course), now());

        $this->getJson('/api/dashboard/admin-stats')->assertOk()
            ->assertJsonPath('data.pending_teachers', 1)
            ->assertJsonPath('data.pending_teacher_approvals', 1)
            ->assertJsonPath('data.pending_payment_requests', 1)
            ->assertJsonPath('data.ungraded_essays', 1)
            ->assertJsonPath('data.draft_courses', 1)
            ->assertJsonMissingPath('data.series');

        $stats = $this->getJson('/api/dashboard/admin-stats?period=30d')->assertOk()->json('data');
        $this->assertCount(30, $stats['series']['enrollments']);
        $this->assertSame(1, end($stats['series']['enrollments'])['value']);
        $this->assertEquals(100, end($stats['series']['revenue'])['value']);
        $this->assertSame(2, $stats['deltas']['courses']);

        $this->getJson('/api/dashboard/queue-counts')->assertOk()->assertJsonPath('data.ungraded_essays', 1);

        Sanctum::actingAs($this->teacher);
        $this->getJson('/api/dashboard/queue-counts')->assertForbidden();
    }
}
