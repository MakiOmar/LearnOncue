<?php

namespace Tests\Feature;

use App\Models\CoursePurchase;
use App\Models\Level;
use App\Models\PaymentRequest;
use App\Services\Video\SelfHostedPlaybackSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class AcceptanceFixesTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_duplicate_manual_reference_returns_conflict_without_sql(): void
    {
        $teacher = $this->makeUser('teacher');
        $first = $this->makeUser('student');
        $second = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'manual', 'price' => 100]);

        Sanctum::actingAs($first);
        $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'manual',
            'payment_method' => 'instapay',
            'reference' => 'DUP-REF-1',
        ])->assertCreated();

        Sanctum::actingAs($second);
        $response = $this->withHeader('Accept-Language', 'ar')->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'manual',
            'payment_method' => 'instapay',
            'reference' => 'DUP-REF-1',
        ])->assertStatus(409);

        $this->assertSame('رقم عملية التحويل هذا مستخدم بالفعل.', $response->json('message'));
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertStringNotContainsString('payment_requests', $response->getContent());
        $this->assertSame(1, PaymentRequest::query()->where('normalized_reference', 'dupref1')->count());
    }

    public function test_arabic_checkout_guard_messages(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'manual', 'price' => 100]);
        $course->enrollments()->create([
            'user_id' => $student->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($student);
        $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/courses/'.$course->id.'/checkout', [
                'method' => 'manual',
                'payment_method' => 'instapay',
                'reference' => 'OWNED-1',
            ])
            ->assertStatus(400)
            ->assertJsonPath('message', 'لديك وصول إلى هذه الدورة في هذا العام الدراسي بالفعل.');
    }

    public function test_guest_can_read_and_play_preview_lesson(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $preview = $this->makeLesson($course, [
            'is_preview' => true,
            'type' => 'video',
            'content' => 'PREVIEW-BODY',
            'video_url' => 'https://video.example/preview.mp4',
        ]);
        $locked = $this->makeLesson($course, [
            'slug' => 'locked-lesson',
            'order_index' => 2,
            'content' => 'LOCKED-BODY',
        ]);

        $this->getJson('/api/lessons/'.$preview->id)
            ->assertOk()
            ->assertJsonPath('data.content', 'PREVIEW-BODY');
        $this->getJson('/api/lessons/'.$preview->id.'/playback')->assertOk();
        $this->getJson('/api/lessons/'.$locked->id)->assertForbidden();
    }

    public function test_student_catalog_with_bearer_token_is_level_scoped(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $tax = $this->taxonomy();
        $otherLevel = Level::create([
            'name' => 'Level 2',
            'name_ar' => 'المستوى 2',
            'name_en' => 'Level 2',
            'educational_stage_id' => $tax['stage']->id,
            'level_number' => 2,
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $mine = $this->makeCourse($teacher, ['slug' => 'student-mine']);
        $other = $this->makeCourse($teacher, ['slug' => 'student-other', 'level_id' => $otherLevel->id]);
        $token = $student->createToken('catalog')->plainTextToken;

        $guestIds = collect($this->getJson('/api/courses')->json('data.data'))->pluck('id');
        $this->assertTrue($guestIds->contains($mine->id));
        $this->assertTrue($guestIds->contains($other->id));

        $ids = collect($this->withToken($token)->getJson('/api/courses')->json('data.data'))->pluck('id');
        $this->assertTrue($ids->contains($mine->id));
        $this->assertFalse($ids->contains($other->id));
    }

    public function test_pending_payment_and_purchase_history(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['checkout_methods' => 'manual', 'price' => 150, 'slug' => 'pending-course']);

        Sanctum::actingAs($student);
        $created = $this->postJson('/api/courses/'.$course->id.'/checkout', [
            'method' => 'manual',
            'payment_method' => 'vodafone_cash',
            'reference' => 'PEND-1',
        ])->assertCreated();

        $this->getJson('/api/courses/slug/'.$course->slug)
            ->assertOk()
            ->assertJsonPath('data.has_access', false)
            ->assertJsonPath('data.pending_payment_request.id', $created->json('data.payment_request.id'));

        $this->getJson('/api/payment-requests/'.$created->json('data.payment_request.id'))
            ->assertOk()
            ->assertJsonPath('data.course.slug', $course->slug);

        CoursePurchase::query()->where('user_id', $student->id)->update(['payment_status' => 'completed']);
        $history = $this->getJson('/api/payments/purchase-history')->assertOk();
        $this->assertSame($course->slug, $history->json('data.data.0.course.slug'));
    }

    public function test_reset_sessions_invalidates_signed_playback(): void
    {
        Storage::fake('lesson_videos');
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $admin = $this->makeUser('admin');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course, ['type' => 'video']);
        $course->enrollments()->create([
            'user_id' => $student->id,
            'status' => 'active',
            'academic_year' => '2026/2027',
            'enrolled_at' => now(),
        ]);

        Sanctum::actingAs($teacher);
        $this->post('/api/lessons/'.$lesson->id.'/video/self-hosted', [
            'file' => UploadedFile::fake()->create('lesson.mp4', 200, 'video/mp4'),
        ])->assertCreated();

        $this->app['auth']->forgetGuards();
        $token = $student->createToken('playback')->plainTextToken;
        $this->withToken($token)->postJson('/api/lessons/'.$lesson->id.'/playback/start', ['playback_session_id' => 'reset-session'])->assertOk();
        $play = $this->withToken($token)->getJson('/api/lessons/'.$lesson->id.'/playback?playback_session_id=reset-session')->assertOk();
        $url = $play->json('data.url');
        $this->assertStringContainsString('uid='.$student->id, $url);
        $this->get($url)->assertOk();

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($admin);
        $this->postJson('/api/admin/users/'.$student->id.'/reset-sessions')->assertOk();

        $this->get($url)->assertForbidden();
        $this->assertFalse(app(SelfHostedPlaybackSigner::class)->verify(
            $lesson->id,
            (string) $lesson->fresh()->video_asset_id,
            time() - 5,
            'x',
            $student->id
        ));
    }
}
