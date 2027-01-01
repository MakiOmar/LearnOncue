<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\CoursePurchase;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class UserDeleteGuardTest extends TestCase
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
        $this->withHeader('Accept-Language', 'en');
    }

    public function test_user_delete_is_refused_by_default_for_each_protected_record(): void
    {
        Sanctum::actingAs($this->admin);
        $course = $this->makeCourse($this->teacher);
        $lesson = $this->makeLesson($course);
        $quiz = $this->makeQuiz($course);
        $content = $this->makeContent($this->teacher);
        $base = fn (User $u) => ['user_id' => $u->id, 'academic_year' => '2026/2027'];

        $cases = [
            'courses' => fn (User $u) => $this->makeCourse($u),
            'content' => fn (User $u) => $this->makeContent($u),
            'enrollments' => fn (User $u) => $course->enrollments()->create($base($u) + ['status' => 'active', 'enrolled_at' => now()]),
            'purchases' => fn (User $u) => CoursePurchase::create($base($u) + ['course_id' => $course->id, 'purchase_type' => 'course', 'amount' => 10, 'final_amount' => 10, 'currency' => 'EGP', 'payment_status' => 'completed']),
            'payments' => fn (User $u) => Payment::create($base($u) + ['course_id' => $course->id, 'gateway' => 'fawry', 'merchant_ref_num' => 'user-guard-1', 'amount' => 10, 'currency' => 'EGP', 'status' => 'pending']),
            'payment requests' => fn (User $u) => PaymentRequest::create($base($u) + ['course_id' => $course->id, 'status' => 'pending', 'payment_method' => 'instapay', 'raw_reference' => 'U1', 'normalized_reference' => 'U1', 'amount' => 10]),
            'quiz attempts' => fn (User $u) => QuizAttempt::create(['user_id' => $u->id, 'quiz_id' => $quiz->id, 'attempt_number' => 1, 'status' => 'completed', 'started_at' => now()]),
            'lesson progress' => fn (User $u) => DB::table('lesson_progress')->insert(['user_id' => $u->id, 'lesson_id' => $lesson->id]),
            'content access' => fn (User $u) => DB::table('content_access')->insert(['user_id' => $u->id, 'content_id' => $content->id, 'access_type' => 'assigned']),
        ];

        foreach ($cases as $label => $create) {
            $user = $this->makeUser('student');
            $user->createToken('device');
            $create($user);

            $message = $this->deleteJson('/api/users/'.$user->id)->assertStatus(422)->json('message');

            $this->assertStringContainsString($label, $message);
            $this->assertModelExists($user);
            $this->assertSame(1, $user->tokens()->count());
        }
    }

    public function test_user_without_records_can_be_deleted(): void
    {
        Sanctum::actingAs($this->admin);
        $user = $this->makeUser('student');
        $user->createToken('device');

        $this->deleteJson('/api/users/'.$user->id)->assertOk();

        $this->assertModelMissing($user);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_bulk_delete_removes_nothing_when_one_user_is_protected(): void
    {
        Sanctum::actingAs($this->admin);
        $free = $this->makeUser('student');
        $this->makeCourse($this->teacher);

        $this->postJson('/api/users/bulk-operations', ['action' => 'delete', 'user_ids' => [$free->id, $this->teacher->id]])->assertStatus(422);

        $this->assertModelExists($free);
        $this->assertModelExists($this->teacher);
    }

    public function test_enabling_the_setting_deletes_users_with_their_content(): void
    {
        Sanctum::actingAs($this->admin);
        $course = $this->makeCourse($this->teacher);
        $other = $this->makeUser('teacher');
        $otherCourse = $this->makeCourse($other);

        $this->getJson('/api/settings')->assertOk()->assertJsonPath('data.delete_user_content', false);
        $this->putJson('/api/settings', ['delete_user_content' => true])->assertOk()->assertJsonPath('data.delete_user_content', true);

        $this->deleteJson('/api/users/'.$this->teacher->id)->assertOk();
        $this->postJson('/api/users/bulk-operations', ['action' => 'delete', 'user_ids' => [$other->id]])
            ->assertOk()->assertJsonPath('data.affected_count', 1);

        $this->assertModelMissing($course);
        $this->assertModelMissing($otherCourse);
    }

    public function test_setting_is_admin_only_and_validated(): void
    {
        $this->getJson('/api/settings')->assertOk()->assertJsonMissingPath('data.delete_user_content');

        Sanctum::actingAs($this->teacher);
        $this->getJson('/api/settings')->assertOk()->assertJsonMissingPath('data.delete_user_content');
        $this->putJson('/api/settings', ['delete_user_content' => true])->assertForbidden();

        Sanctum::actingAs($this->admin);
        $this->putJson('/api/settings', ['delete_user_content' => 'maybe'])->assertStatus(422);
    }

    private function makeContent(User $owner): Content
    {
        $tax = $this->taxonomy();

        return Content::create([
            'teacher_id' => $owner->id,
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'status' => 'published',
        ]);
    }
}
