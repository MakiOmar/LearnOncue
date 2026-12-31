<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeUser('admin', ['name' => 'Zed Admin']);
        Sanctum::actingAs($this->admin);
    }

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('users.csv', $content);
    }

    public function test_status_filters_and_sorting(): void
    {
        $active = $this->makeUser('student', ['name' => 'Alpha']);
        $active->forceFill(['email_verified_at' => null])->save();
        $inactive = $this->makeUser('student', ['name' => 'Beta', 'is_active' => false]);
        $inactive->forceFill(['email_verified_at' => now()])->save();

        $ids = fn (string $query) => collect($this->getJson("/api/users?{$query}")->assertOk()->json('data.data'))->pluck('id')->all();

        $this->assertContains($active->id, $ids('status=active'));
        $this->assertNotContains($inactive->id, $ids('status=active'));
        $this->assertSame([$inactive->id], $ids('status=inactive'));
        $this->assertContains($active->id, $ids('status=unverified'));
        $this->assertNotContains($inactive->id, $ids('status=unverified'));
        $this->assertSame([$active->id, $inactive->id], $ids('role=student&sort_by=name&sort_order=asc'));
        $this->assertSame([$inactive->id, $active->id], $ids('role=student&sort_by=name&sort_order=desc'));
        $this->getJson('/api/users?sort_by=password&sort_order=sideways')->assertOk();
    }

    public function test_verify_and_unverify_are_saved(): void
    {
        $user = $this->makeUser('student');
        $user->forceFill(['email_verified_at' => null])->save();

        $this->postJson("/api/users/{$user->id}/verify")->assertOk();
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->postJson("/api/users/{$user->id}/unverify")->assertOk();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_deactivate_and_reactivate(): void
    {
        $user = $this->makeUser('student');
        $user->createToken('test');

        $this->postJson("/api/users/{$user->id}/deactivate")->assertOk();
        $this->assertFalse($user->fresh()->is_active);
        $this->assertSame(0, $user->tokens()->count());

        $this->postJson("/api/users/{$user->id}/activate")->assertOk();
        $this->assertTrue($user->fresh()->is_active);

        $this->postJson("/api/users/{$this->admin->id}/deactivate")->assertStatus(422);
        $this->putJson("/api/users/{$this->admin->id}", ['is_active' => false])->assertStatus(422);
        $this->deleteJson("/api/users/{$this->admin->id}")->assertStatus(422);
    }

    public function test_password_reset_link_opens_the_dashboard(): void
    {
        Notification::fake();
        config(['app.dashboard_url' => 'https://example.test/dashboard']);
        $user = $this->makeUser('student', ['email' => 'reset@example.test']);

        $this->postJson("/api/users/{$user->id}/send-password-reset")->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            return str_starts_with($url, 'https://example.test/dashboard/reset-password?token=')
                && str_contains($url, 'email=reset%40example.test');
        });
    }

    public function test_bulk_operations(): void
    {
        $users = collect(range(1, 3))->map(fn () => $this->makeUser('student'));
        $ids = $users->pluck('id')->all();
        $users[0]->createToken('test');

        $this->postJson('/api/users/bulk-operations', ['action' => 'deactivate', 'user_ids' => [...$ids, $this->admin->id]])
            ->assertOk()->assertJsonPath('data.affected_count', 3);
        $this->assertTrue($this->admin->fresh()->is_active);
        $this->assertSame(0, $users[0]->tokens()->count());

        $this->postJson('/api/users/bulk-operations', ['action' => 'delete', 'user_ids' => [$ids[0], $this->admin->id]])->assertStatus(422);
        $this->postJson('/api/users/bulk-operations', ['action' => 'delete', 'user_ids' => $ids])
            ->assertOk()->assertJsonPath('data.affected_count', 3);
        $this->assertSame(0, User::whereIn('id', $ids)->count());
    }

    public function test_export_uses_list_filters(): void
    {
        $this->makeUser('teacher', ['name' => '=Formula', 'email' => 'teacher-x@example.test']);
        $this->makeUser('student', ['email' => 'student-x@example.test']);

        $body = $this->get('/api/users/export?filters[role]=teacher')->assertOk()->streamedContent();

        $this->assertStringContainsString('teacher-x@example.test', $body);
        $this->assertStringNotContainsString('student-x@example.test', $body);
        $this->assertStringContainsString("'=Formula", $body);
    }

    public function test_import_validates_each_row(): void
    {
        $file = "\xEF\xBB\xBFname,email,role,password,is_active,email_verified\n"
            ."One,one@example.test,student,password123,0,1\n"
            ."Two,two@example.test,teacher,,1,0\n"
            ."Bad,not-an-email,student,,1,0\n"
            ."Dup,one@example.test,student,,1,0\n";

        $this->post('/api/users/import', ['file' => $this->csv($file), 'update_existing' => 'false'], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.imported_count', 2)
            ->assertJsonPath('data.failed_count', 2)
            ->assertJsonPath('data.errors.0.row', 4)
            ->assertJsonPath('data.errors.0.field', 'email');

        $one = User::where('email', 'one@example.test')->first();
        $this->assertFalse($one->is_active);
        $this->assertNotNull($one->email_verified_at);

        $this->post('/api/users/import', ['file' => $this->csv($file), 'update_existing' => '1'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.updated_count', 2);
    }

    public function test_import_rejects_other_files(): void
    {
        $this->post('/api/users/import', ['file' => UploadedFile::fake()->create('users.xlsx', 1)], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('file');
        $this->post('/api/users/import', ['file' => $this->csv("foo,bar\n1,2\n")], ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_course_and_content_sorting(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $cheap = $this->makeCourse($teacher, ['price' => 10, 'slug' => 'cheap']);
        $dear = $this->makeCourse($teacher, ['price' => 90, 'slug' => 'dear']);

        $this->getJson('/api/courses?sort_by=price&sort_order=asc')->assertOk()->assertJsonPath('data.data.0.id', $cheap->id);
        $this->getJson('/api/courses?sort_by=price&sort_order=desc')->assertOk()->assertJsonPath('data.data.0.id', $dear->id);
        $this->getJson('/api/courses?sort_by=price&sort_order=bogus')->assertOk();

        $tax = $this->taxonomy();
        $make = function (string $title, int $duration) use ($tax, $teacher) {
            $content = \App\Models\Content::create([
                'subject_id' => $tax['subject']->id, 'educational_stage_id' => $tax['stage']->id,
                'teacher_id' => $teacher->id, 'duration' => $duration, 'status' => 'published',
            ]);
            $content->translations()->create(['locale' => 'ar', 'title' => $title]);
            $content->translations()->create(['locale' => 'en', 'title' => $title]);

            return $content;
        };
        $short = $make('قصير', 10);
        $make('طويل', 100);

        $this->getJson('/api/content?sort_by=duration&sort_order=asc')->assertOk()->assertJsonPath('data.data.0.id', $short->id);
        $this->getJson('/api/content?search='.urlencode('قصير'))->assertOk()->assertJsonPath('data.total', 1);

        $firstLesson = $this->makeLesson($cheap, ['order_index' => 1, 'duration_minutes' => 5]);
        $laterLesson = $this->makeLesson($cheap, ['order_index' => 2, 'duration_minutes' => 40]);
        $this->getJson('/api/lessons?course_id='.$cheap->id.'&sort_by=duration_minutes&sort_order=desc')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $laterLesson->id);
        $this->getJson('/api/lessons?sort_by=duration_minutes&sort_order=sideways')->assertOk();
        $this->getJson('/api/lessons?sort_by=drop_table&sort_order=asc')->assertOk();

        $earlierQuiz = $this->makeQuiz($cheap, $firstLesson, ['published_at' => now()->subDay()]);
        $laterQuiz = $this->makeQuiz($cheap, $laterLesson, ['published_at' => now()]);
        $this->getJson('/api/quizzes?course_id='.$cheap->id.'&sort_by=published_at&sort_order=desc')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $laterQuiz->id);
        $this->getJson('/api/quizzes?course_id='.$cheap->id.'&sort_by=published_at&sort_order=asc')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $earlierQuiz->id);
        $this->getJson('/api/quizzes?sort_by=password&sort_order=bogus')->assertOk();
    }
}
