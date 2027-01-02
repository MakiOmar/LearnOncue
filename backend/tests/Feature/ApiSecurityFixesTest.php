<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\Video\SelfHostedPlaybackSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class ApiSecurityFixesTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        Cache::flush();
    }

    public function test_quiz_lesson_must_belong_to_the_quiz_course(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $own = $this->makeLesson($course);
        $foreign = $this->makeLesson($this->makeCourse($this->makeUser('teacher')));
        $payload = ['translations' => ['ar' => ['title' => 'اختبار']], 'type' => 'practice'];
        Sanctum::actingAs($teacher);

        $this->postJson('/api/quizzes', $payload + ['course_id' => $course->id, 'lesson_id' => $foreign->id])
            ->assertStatus(422)->assertJsonValidationErrors('lesson_id');
        $this->postJson('/api/courses/'.$course->id.'/quizzes', $payload + ['course_id' => $foreign->course_id, 'lesson_id' => $foreign->id])
            ->assertStatus(422)->assertJsonValidationErrors('lesson_id');
        $this->postJson('/api/quizzes', $payload + ['lesson_id' => $foreign->id])->assertForbidden();

        $id = $this->postJson('/api/quizzes', $payload + ['course_id' => $course->id, 'lesson_id' => $own->id])->assertCreated()->json('data.id');
        $lessonOnly = $this->postJson('/api/quizzes', $payload + ['lesson_id' => $own->id])->assertCreated()->json('data.id');

        foreach ([$id, $lessonOnly] as $quizId) {
            $this->putJson('/api/quizzes/'.$quizId, ['lesson_id' => $foreign->id])
                ->assertStatus(422)->assertJsonValidationErrors('lesson_id');
            $this->putJson('/api/quizzes/'.$quizId, ['lesson_id' => $this->makeLesson($course)->id])->assertOk();
        }
    }

    public function test_unapproved_teacher_can_draft_but_not_publish_content(): void
    {
        $teacher = $this->makeUser('teacher', ['approval_status' => 'pending']);
        Sanctum::actingAs($teacher);

        $this->postJson('/api/content', $this->contentPayload('published'))->assertForbidden();
        $id = $this->postJson('/api/content', $this->contentPayload('draft'))->assertCreated()->json('data.id');
        $this->putJson('/api/content/'.$id, ['status' => 'published'])->assertForbidden();

        $teacher->update(['approval_status' => 'approved']);
        $this->putJson('/api/content/'.$id, ['status' => 'published'])->assertOk();
    }

    public function test_content_responses_expose_only_public_teacher_fields(): void
    {
        Sanctum::actingAs($this->makeUser('teacher'));
        $payload = $this->contentPayload('published');
        $created = $this->postJson('/api/content', $payload)->assertCreated();
        $id = $created->json('data.id');

        $teachers = [
            $created->json('data.teacher'),
            $this->putJson('/api/content/'.$id, ['duration' => 5])->assertOk()->json('data.teacher'),
        ];

        Sanctum::actingAs($this->makeUser('student'));
        $teachers[] = $this->getJson('/api/content/'.$id)->assertOk()->json('data.teacher');
        foreach (['', '/search?q=needle', '/by-subject/'.$payload['subject_id'], '/by-stage/'.$payload['educational_stage_id']] as $path) {
            $rows = collect($this->getJson('/api/content'.$path)->assertOk()->json('data.data'));
            $teachers[] = $rows->firstWhere('id', $id)['teacher'];
        }

        foreach ($teachers as $teacher) {
            $this->assertEqualsCanonicalizing(['id', 'name', 'profile_image'], array_keys($teacher));
        }
    }

    public function test_refresh_revokes_only_the_presented_staff_token(): void
    {
        $teacher = $this->makeUser('teacher');
        $old = $teacher->createToken('auth_token')->plainTextToken;
        $other = $teacher->createToken('auth_token')->plainTextToken;

        $new = $this->withToken($old)->postJson('/api/auth/refresh')->assertOk()->json('data.token');

        $this->assertTokenStatus($old, 401);
        $this->assertTokenStatus($new, 200);
        $this->assertTokenStatus($other, 200);
    }

    public function test_password_changes_and_session_resets_revoke_staff_tokens(): void
    {
        config(['http-rate-limits.auth_per_minute' => 50, 'http-rate-limits.auth_email_per_minute' => 50]);

        foreach (['teacher', 'admin'] as $role) {
            $user = $this->makeUser($role);
            $current = $user->createToken('auth_token')->plainTextToken;
            $other = $user->createToken('auth_token')->plainTextToken;

            $this->app['auth']->forgetGuards();
            $this->withToken($current)->postJson('/api/auth/change-password', [
                'current_password' => 'password', 'new_password' => 'password123', 'new_password_confirmation' => 'password123',
            ])->assertOk();
            $this->assertTokenStatus($current, 200);
            $this->assertTokenStatus($other, 401);

            $this->postJson('/api/auth/reset-password', [
                'email' => $user->email, 'token' => Password::createToken($user),
                'password' => 'newpass123', 'password_confirmation' => 'newpass123',
            ])->assertOk();
            $this->assertTokenStatus($current, 401);

            $user->createToken('auth_token');
            $this->flushHeaders();
            Sanctum::actingAs($this->makeUser('admin'));
            $this->postJson('/api/admin/users/'.$user->id.'/reset-sessions')->assertOk();
            $this->assertSame(0, $user->tokens()->count());
        }
    }

    public function test_hidden_answers_stay_hidden_after_submit(): void
    {
        [$quiz, $student, $question] = $this->quizWorld(['show_correct_answers' => false, 'show_explanations' => true]);
        Sanctum::actingAs($student);
        $base = '/api/quizzes/'.$quiz->id;

        $id = $this->postJson($base.'/start')->assertCreated()->json('data.id');
        $submit = $this->postJson($base.'/submit', ['attempt_id' => $id, 'answers' => [$question->id => 'right']])
            ->assertOk()->assertJsonPath('data.score_data.percentage', 100);

        foreach ([$submit, $this->getJson($base.'/attempts')->assertOk(), $this->getJson($base.'/results')->assertOk()] as $response) {
            foreach (['is_correct', 'points_earned', 'SECRET-WHY'] as $leak) {
                $this->assertStringNotContainsString($leak, $response->getContent());
            }
        }

        $this->assertTrue(QuizAttempt::find($id)->results[$question->id]['is_correct']);
    }

    public function test_submit_respects_explanation_and_review_settings(): void
    {
        [$quiz, $student, $question] = $this->quizWorld(['show_correct_answers' => true, 'show_explanations' => false, 'max_attempts' => 5]);
        Sanctum::actingAs($student);
        $submit = function () use ($quiz, $question) {
            $id = $this->postJson('/api/quizzes/'.$quiz->id.'/start')->assertCreated()->json('data.id');

            return $this->postJson('/api/quizzes/'.$quiz->id.'/submit', ['attempt_id' => $id, 'answers' => [$question->id => 'right']])
                ->assertOk()->json('data.results.'.$question->id);
        };

        $result = $submit();
        $this->assertTrue($result['is_correct']);
        $this->assertArrayNotHasKey('explanation', $result);

        $quiz->update(['show_explanations' => true]);
        $this->assertSame('SECRET-WHY', $submit()['explanation']);

        $quiz->update(['allow_review' => false]);
        $result = $submit();
        $this->assertArrayNotHasKey('is_correct', $result);
        $this->assertArrayNotHasKey('points_earned', $result);
    }

    public function test_attempt_export_neutralizes_formulas(): void
    {
        [$quiz, $student] = $this->quizWorld();
        $student->update(['name' => '=HYPERLINK("http://x")']);
        QuizAttempt::create([
            'user_id' => $student->id, 'quiz_id' => $quiz->id, 'attempt_number' => 1,
            'status' => 'completed', 'started_at' => now(), 'completed_at' => now(), 'score' => 5, 'percentage' => 50,
        ]);

        Sanctum::actingAs($quiz->course->instructor);
        $lines = explode("\n", $this->get('/api/quizzes/'.$quiz->id.'/export-attempts')->assertOk()->getContent());
        $this->assertStringStartsWith('Attempt ID,User Name,Email', $lines[0]);
        $row = str_getcsv($lines[1], escape: '');
        $this->assertCount(10, $row);
        $this->assertSame('\'=HYPERLINK("http://x")', $row[1]);
    }

    public function test_lesson_video_cannot_point_at_another_lessons_file(): void
    {
        $disk = Storage::fake('lesson_videos');
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course, ['type' => 'video', 'video_provider' => 'self_hosted', 'video_asset_id' => 'mine']);
        $own = 'lesson-videos/'.$lesson->id.'/mine.MP4';
        $lesson->update(['video_url' => $own]);
        $victim = $this->makeLesson($this->makeCourse($this->makeUser('teacher')));
        $foreign = 'lesson-videos/'.$victim->id.'/theirs.mp4';
        $disk->put($own, 'own-bytes');
        $disk->put($foreign, 'foreign-bytes');
        Sanctum::actingAs($teacher);

        $this->postJson('/api/courses/'.$course->id.'/lessons', [
            'translations' => ['ar' => ['title' => 'درس']], 'type' => 'video', 'video_url' => $foreign,
        ])->assertStatus(422)->assertJsonValidationErrors('video_url');
        foreach (['/api/lessons/'.$lesson->id, '/api/courses/'.$course->id.'/lessons/'.$lesson->id] as $url) {
            $this->putJson($url, ['video_url' => $foreign])->assertStatus(422)->assertJsonValidationErrors('video_url');
            $this->putJson($url, ['video_url' => $own])->assertOk();
        }

        $lesson->update(['video_url' => $foreign]);
        $stream = app(SelfHostedPlaybackSigner::class)->url($lesson->id, 'mine');
        $this->assertSame('own-bytes', $this->get($stream)->assertOk()->streamedContent());
        $disk->delete($own);
        $this->get($stream)->assertNotFound();

        $this->putJson('/api/lessons/'.$lesson->id, ['video_url' => 'https://vimeo.com/123'])->assertOk();
        $this->assertNull($lesson->fresh()->video_asset_id);
    }

    public function test_password_reset_does_not_reveal_accounts(): void
    {
        Notification::fake();
        config(['http-rate-limits.auth_per_minute' => 50, 'http-rate-limits.auth_email_per_minute' => 50]);
        $user = $this->makeUser('student');

        $known = $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk()->json();
        $this->assertSame($known, $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk()->json());
        $this->assertSame($known, $this->postJson('/api/auth/forgot-password', ['email' => 'nobody@test.com'])->assertOk()->json());

        foreach (['verify-reset-token' => [], 'reset-password' => ['password' => 'newpass123', 'password_confirmation' => 'newpass123']] as $path => $extra) {
            $bad = $this->postJson('/api/auth/'.$path, $extra + ['email' => $user->email, 'token' => 'bad'])->assertStatus(400)->json();
            $this->assertSame($bad, $this->postJson('/api/auth/'.$path, $extra + ['email' => 'nobody@test.com', 'token' => 'bad'])->assertStatus(400)->json());
        }
    }

    public function test_reset_token_check_rejects_hashes_and_expired_tokens(): void
    {
        $user = $this->makeUser('student');
        $token = Password::createToken($user);
        $verify = fn (string $value) => $this->postJson('/api/auth/verify-reset-token', ['email' => $user->email, 'token' => $value]);

        $verify($token)->assertOk();
        $verify(DB::table('password_reset_tokens')->where('email', $user->email)->value('token'))->assertStatus(400);

        $this->travel(61)->minutes();
        $verify($token)->assertStatus(400);
    }

    public function test_login_is_limited_per_account_across_ips(): void
    {
        config(['http-rate-limits.auth_per_minute' => 2, 'http-rate-limits.auth_email_per_minute' => 3]);
        $login = fn (int $ip, string $email = 'target@test.com') => $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.'.$ip])
            ->postJson('/api/auth/login', ['email' => $email, 'password' => 'wrong']);

        $login(1)->assertUnauthorized();
        $login(2, 'TARGET@test.com')->assertUnauthorized();
        $login(3)->assertUnauthorized();
        $login(4)->assertStatus(429);
        $login(4, 'other@test.com')->assertUnauthorized();
    }

    public function test_quiz_limit_counts_each_successful_start_once(): void
    {
        [$quiz, $student] = $this->quizWorld(['status' => 'draft']);
        Sanctum::actingAs($student);
        $key = 'quiz_attempts_user_'.$student->id;
        $url = '/api/quizzes/'.$quiz->id.'/start';

        $this->postJson($url)->assertNotFound();
        $this->assertSame(0, (int) Cache::get($key, 0));

        $quiz->update(['status' => 'published']);
        $this->postJson($url)->assertCreated();
        $this->postJson($url)->assertOk();
        $this->assertSame(1, (int) Cache::get($key));
    }

    public function test_public_test_route_is_gone(): void
    {
        $this->getJson('/api/test')->assertNotFound();
    }

    private function contentPayload(string $status): array
    {
        $tax = $this->taxonomy();

        return [
            'translations' => ['ar' => ['title' => 'needle'], 'en' => ['title' => 'needle']],
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'status' => $status,
        ];
    }

    private function assertTokenStatus(string $token, int $status): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/auth/profile')->assertStatus($status);
    }

    /**
     * @return array{Quiz, User, QuizQuestion}
     */
    private function quizWorld(array $overrides = []): array
    {
        $student = $this->makeUser('student');
        $course = $this->makeCourse($this->makeUser('teacher'), ['pricing_type' => 'free', 'price' => 0]);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $quiz = $this->makeQuiz($course, null, $overrides);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id, 'question' => 'Q', 'type' => 'fill_blank', 'points' => 10,
            'explanation' => 'SECRET-WHY', 'settings' => ['answers' => ['right']], 'order_index' => 1,
        ]);
        $fields = ['question' => 'Q', 'explanation' => 'SECRET-WHY'];
        $this->withTranslations($question, $fields, $fields);

        return [$quiz, $student, $question];
    }
}
