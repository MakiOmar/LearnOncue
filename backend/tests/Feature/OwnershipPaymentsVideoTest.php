<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Services\Video\GumletClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class OwnershipPaymentsVideoTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->app->bind(GumletClientInterface::class, fn () => new class implements GumletClientInterface {
            public function createUpload(array $payload): array
            {
                return ['asset_id' => 'gumlet-asset-1', 'upload_url' => 'https://upload.test/1'];
            }

            public function signedPlaybackUrl(string $assetId, int $ttlSeconds = 120): string
            {
                return 'https://video.test/'.$assetId.'?signed=1';
            }
        });
    }

    public function test_teachers_are_isolated_and_admin_can_oversee(): void
    {
        $teacherA = $this->makeUser('teacher');
        $teacherB = $this->makeUser('teacher');
        $admin = $this->makeUser('admin');
        $courseA = $this->makeCourse($teacherA);
        $courseB = $this->makeCourse($teacherB, ['slug' => 'course-b']);
        $lessonB = $this->makeLesson($courseB);
        $quizB = $this->makeQuiz($courseB, $lessonB);

        Sanctum::actingAs($teacherA);
        $this->putJson('/api/courses/'.$courseB->id, ['title' => 'hack'])->assertStatus(403);
        $this->putJson('/api/courses/'.$courseB->id.'/lessons/'.$lessonB->id, ['title' => 'hack'])->assertStatus(403);
        $this->putJson('/api/quizzes/'.$quizB->id, ['title' => 'hack'])->assertStatus(403);
        $this->getJson('/api/courses/'.$courseB->id.'/enrolled-users')->assertStatus(403);

        Storage::fake('public');
        Sanctum::actingAs($teacherB);
        $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('b.jpg')])->assertCreated();
        $mediaB = Media::where('uploaded_by', $teacherB->id)->first();

        Sanctum::actingAs($teacherA);
        $list = $this->getJson('/api/media')->assertOk();
        $ids = collect($list->json('data.data'))->pluck('id');
        $this->assertFalse($ids->contains($mediaB->id));
        $this->getJson('/api/media/'.$mediaB->id)->assertStatus(404);

        Sanctum::actingAs($admin);
        $this->getJson('/api/courses/'.$courseA->id)->assertOk();
        $this->getJson('/api/courses/'.$courseB->id)->assertOk();
        $this->getJson('/api/courses')->assertOk();
        $this->getJson('/api/admin/courses')->assertNotFound();
        $this->postJson('/api/admin/system-maintenance', ['action' => 'backup_data'])->assertNotFound();
    }

    public function test_pending_teacher_cannot_publish_or_upload_video(): void
    {
        $pending = $this->makeUser('teacher', ['approval_status' => 'pending']);
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($pending);
        $this->postJson('/api/courses', $this->coursePayload($pending, ['status' => 'published']))->assertStatus(403);
        $created = $this->postJson('/api/courses', $this->coursePayload($pending, ['status' => 'draft']))->assertCreated();
        $this->putJson('/api/courses/'.$created->json('data.id'), ['status' => 'published'])->assertStatus(403);
        $course = $this->makeCourse($pending, ['status' => 'draft', 'published_at' => null]);
        $lesson = $this->makeLesson($course);
        $this->postJson('/api/lessons/'.$lesson->id.'/video/start', ['provider' => 'self_hosted'])->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->postJson('/api/users/'.$pending->id.'/approve-teacher')->assertOk();
        Sanctum::actingAs($pending->fresh());
        $this->putJson('/api/courses/'.$created->json('data.id'), ['status' => 'published'])->assertOk();

        $rejected = $this->makeUser('teacher', ['approval_status' => 'pending']);
        Sanctum::actingAs($admin);
        $this->postJson('/api/users/'.$rejected->id.'/reject-teacher', ['rejection_reason' => 'Incomplete profile'])->assertOk();
        Sanctum::actingAs($rejected->fresh());
        $rejectedCourse = $this->makeCourse($rejected, ['status' => 'draft', 'published_at' => null, 'slug' => 'rej']);
        $this->putJson('/api/courses/'.$rejectedCourse->id, ['status' => 'published'])->assertStatus(403);
    }

    public function test_payment_requests_are_idempotent_and_owned(): void
    {
        $teacherA = $this->makeUser('teacher');
        $teacherB = $this->makeUser('teacher');
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacherA);

        Sanctum::actingAs($student);
        $first = $this->postJson('/api/courses/'.$course->id.'/payment-requests', [
            'payment_method' => 'instapay',
            'reference' => 'INSTA-123',
        ])->assertCreated();
        $this->postJson('/api/courses/'.$course->id.'/payment-requests', [
            'payment_method' => 'instapay',
            'reference' => 'insta 123',
        ])->assertStatus(409);

        Sanctum::actingAs($teacherB);
        $this->postJson('/api/payment-requests/'.$first->json('data.id').'/approve')->assertStatus(403);

        Sanctum::actingAs($teacherA);
        $this->postJson('/api/payment-requests/'.$first->json('data.id').'/approve')->assertOk();
        $this->postJson('/api/payment-requests/'.$first->json('data.id').'/approve')->assertOk();
        $this->assertSame(1, $course->enrollments()->where('user_id', $student->id)->count());

        $student2 = $this->makeUser('student');
        Sanctum::actingAs($student2);
        $second = $this->postJson('/api/courses/'.$course->id.'/payment-requests', [
            'payment_method' => 'vodafone_cash',
            'reference' => 'VF-999',
        ])->assertCreated();
        Sanctum::actingAs($admin);
        $this->postJson('/api/payment-requests/'.$second->json('data.id').'/reject', ['rejection_reason' => 'Reference not found'])->assertOk();
        Sanctum::actingAs($student2);
        $this->postJson('/api/courses/'.$course->id.'/payment-requests', [
            'payment_method' => 'vodafone_cash',
            'reference' => 'VF-999',
        ])->assertStatus(409);
        $this->postJson('/api/courses/'.$course->id.'/payment-requests', [
            'payment_method' => 'vodafone_cash',
            'reference' => 'VF-1000',
        ])->assertCreated();
        Sanctum::actingAs($teacherA);
        $this->postJson('/api/payment-requests/'.$second->json('data.id').'/release-reference')->assertOk();
        Sanctum::actingAs($student2);
        $this->postJson('/api/courses/'.$course->id.'/payment-requests', [
            'payment_method' => 'vodafone_cash',
            'reference' => 'VF-999',
        ])->assertStatus(409);
    }

    public function test_video_upload_and_playback_rules(): void
    {
        Storage::fake('lesson_videos');
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course, ['type' => 'video']);

        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$lesson->id.'/video/start', ['provider' => 'self_hosted'])->assertStatus(403);

        Sanctum::actingAs($teacher);
        $this->postJson('/api/lessons/'.$lesson->id.'/video/start', ['provider' => 'self_hosted'])->assertOk();
        $this->post('/api/lessons/'.$lesson->id.'/video/self-hosted', [
            'file' => UploadedFile::fake()->create('lesson.php', 200, 'video/mp4'),
        ], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/api/lessons/'.$lesson->id.'/video/self-hosted', [
            'file' => UploadedFile::fake()->create('lesson.mp4', 200, 'video/mp4'),
        ])->assertCreated();
        $this->assertStringEndsWith('.mp4', (string) $lesson->fresh()->video_url);

        $this->getJson('/api/lessons/'.$lesson->id.'/playback')->assertOk();
        $public = $this->get('/storage/'.$lesson->fresh()->video_url);
        $this->assertContains($public->status(), [403, 404]);

        $this->getJson('/api/lessons/'.$lesson->id.'/playback');
        auth()->forgetGuards();
        $this->getJson('/api/lessons/'.$lesson->id.'/playback')->assertStatus(403);

        Sanctum::actingAs($student);
        $this->getJson('/api/lessons/'.$lesson->id.'/playback')->assertStatus(403);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $student->createToken('playback');
        $this->getJson('/api/lessons/'.$lesson->id.'/playback')->assertStatus(409);
        $this->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'student-session'])->assertOk();
        $play = $this->getJson('/api/lessons/'.$lesson->id.'/playback?playback_session_id=student-session')->assertOk();
        $this->assertStringContainsString('signature=', $play->json('data.url'));
        $this->assertStringContainsString('sid=student-session', $play->json('data.url'));
        $stream = $this->get($play->json('data.url'));
        $stream->assertOk();
        $this->assertNotSame('', $stream->streamedContent() ?: $stream->getContent());
        $partial = $this->get($play->json('data.url'), ['Range' => 'bytes=0-3']);
        $this->assertContains($partial->baseResponse->getStatusCode(), [200, 206]);

        Sanctum::actingAs($teacher);
        $gumletLesson = $this->makeLesson($course, ['type' => 'video', 'slug' => 'gumlet-lesson', 'order_index' => 3]);
        $start = $this->postJson('/api/lessons/'.$gumletLesson->id.'/video/start', ['provider' => 'gumlet'])->assertOk();
        $this->assertArrayNotHasKey('api_key', $start->json('data'));
        Sanctum::actingAs($student);
        $this->postJson('/api/lessons/'.$gumletLesson->id.'/playback/start', ['playback_session_id' => 'gumlet-session', 'takeover' => true])->assertOk();
        $gumletPlay = $this->getJson('/api/lessons/'.$gumletLesson->id.'/playback?playback_session_id=gumlet-session')->assertOk();
        $this->assertStringContainsString('signed=1', $gumletPlay->json('data.url'));
        $this->assertStringNotContainsString('GUMLET', json_encode($gumletPlay->json()));
    }

    public function test_teacher_student_list_and_dashboards(): void
    {
        $teacherA = $this->makeUser('teacher');
        $teacherB = $this->makeUser('teacher');
        $studentA = $this->makeUser('student');
        $studentB = $this->makeUser('student');
        $courseA = $this->makeCourse($teacherA, ['pricing_type' => 'free', 'price' => 0]);
        $courseB = $this->makeCourse($teacherB, ['pricing_type' => 'free', 'price' => 0, 'slug' => 'b-free']);
        $courseA->enrollments()->create(['user_id' => $studentA->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $courseB->enrollments()->create(['user_id' => $studentB->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);

        Sanctum::actingAs($teacherA);
        $students = $this->getJson('/api/dashboard/teacher-students')->assertOk();
        $ids = collect($students->json('data.data'))->pluck('id');
        $this->assertTrue($ids->contains($studentA->id));
        $this->assertFalse($ids->contains($studentB->id));
        $this->getJson('/api/dashboard/teacher-stats')->assertOk();
        $this->getJson('/api/dashboard/admin-stats')->assertStatus(403);

        Sanctum::actingAs($studentA);
        $this->getJson('/api/dashboard/student-stats')->assertOk();
        $this->getJson('/api/payments/purchase-history')->assertOk();
    }
}
