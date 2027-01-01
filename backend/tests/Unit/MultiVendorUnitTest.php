<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\User;
use App\Services\LessonAccessService;
use App\Services\QuizGradingService;
use App\Services\SettingsService;
use App\Services\Video\SelfHostedPlaybackSigner;
use App\Services\Video\VideoProviderResolver;
use App\Support\PaymentReference;
use App\Support\RoleHelper;
use App\Support\Slug;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class MultiVendorUnitTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_lesson_access_service_rules(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $preview = $this->makeLesson($course, ['is_preview' => true, 'slug' => 'preview-1']);
        $paid = $this->makeLesson($course, ['slug' => 'paid-1', 'order_index' => 2]);
        $quiz = $this->makeQuiz($course, $paid);
        $access = app(LessonAccessService::class);

        $this->assertTrue($access->canReadLesson(null, $preview));
        $this->assertFalse($access->canReadLesson(null, $paid));
        $this->assertFalse($access->canReadQuiz(null, $quiz));

        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->assertTrue($access->canReadLesson($student, $paid));
        $this->assertTrue($access->canReadQuiz($student, $quiz));
    }

    public function test_payment_reference_normalization(): void
    {
        $this->assertSame('insta123', PaymentReference::normalize(' INSTA-123 '));
        $this->assertSame(PaymentReference::normalize('INSTA-123'), PaymentReference::normalize('insta 123'));
    }

    public function test_settings_service_reads_and_writes(): void
    {
        $settings = app(SettingsService::class);
        $settings->setMany([
            'translations' => [
                'ar' => ['site_name' => 'منصة', 'hero_title' => 'تعلم'],
            ],
            'accent_color' => '#0D9488',
            'contact_email' => 'secret@example.com',
            'video_providers' => 'self_hosted',
            'install_completed_at' => now()->toIso8601String(),
        ]);

        $this->assertSame('منصة', $settings->resolvedText('ar')['site_name']);
        $this->assertSame('#0D9488', $settings->get('accent_color'));
        $this->assertSame('تعلم', $settings->resolvedText('ar')['hero_title']);
        $this->assertSame(['self_hosted'], $settings->enabledVideoProviders());
        $this->assertTrue($settings->isInstallCompleted());
        $public = $settings->publicSettings();
        $this->assertSame('#0D9488', $public['accent_color']);
        $this->assertArrayNotHasKey('contact_email', $public);
        $this->assertTrue($settings->isSearchIndexingEnabled());
        $this->assertTrue($public['search_indexing_enabled']);

        $settings->set('search_indexing_enabled', false);
        $this->assertFalse($settings->isSearchIndexingEnabled());
        $this->assertFalse($settings->publicSettings()['search_indexing_enabled']);
    }

    public function test_video_provider_resolver_and_disabled_provider(): void
    {
        $settings = app(SettingsService::class);
        $settings->set('video_providers', 'self_hosted');
        $resolver = app(VideoProviderResolver::class);
        $this->assertSame('self_hosted', $resolver->resolve('self_hosted')->name());
        $this->expectException(\InvalidArgumentException::class);
        $resolver->resolve('gumlet');
    }

    public function test_self_hosted_signer(): void
    {
        $signer = app(SelfHostedPlaybackSigner::class);
        $expires = time() + 60;
        $signature = $signer->sign(1, 'asset', $expires, 9);
        $this->assertTrue($signer->verify(1, 'asset', $expires, $signature, 9));
        $this->assertFalse($signer->verify(1, 'asset', $expires, $signature, 8));
        $this->assertFalse($signer->verify(1, 'asset', time() - 10, $signer->sign(1, 'asset', time() - 10)));
        $this->assertFalse($signer->verify(1, 'asset', $expires, 'tampered'));
    }

    public function test_role_helper_maps_teacher_not_instructor(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->assertTrue(RoleHelper::isTeacher($teacher));
        $this->assertFalse(RoleHelper::isTeacher(new User(['role' => 'instructor'])));
        $this->assertSame('teacher', RoleHelper::normalize('teacher'));
        $this->assertNotSame('teacher', RoleHelper::normalize('instructor'));
    }

    public function test_quiz_grading_and_foreign_teacher_denied(): void
    {
        $owner = $this->makeUser('teacher');
        $other = $this->makeUser('teacher');
        $course = $this->makeCourse($owner, ['pricing_type' => 'free', 'price' => 0]);
        $quiz = $this->makeQuiz($course);
        $question = $quiz->questions()->create(['question' => '2+2', 'type' => 'multiple_choice', 'points' => 10, 'order_index' => 1]);
        $correct = $question->options()->create(['option_text' => '4', 'is_correct' => true, 'order_index' => 1]);
        $question->options()->create(['option_text' => '5', 'is_correct' => false, 'order_index' => 2]);

        $grade = app(QuizGradingService::class)->gradeAttempt($quiz->fresh(), [$question->id => $correct->id]);
        $this->assertSame(100.0, (float) $grade['percentage']);
        $this->assertTrue($grade['passed']);
        $this->assertFalse(app(QuizGradingService::class)->userCanManageQuiz($quiz, $other->id));
        $this->assertTrue(app(QuizGradingService::class)->userCanManageQuiz($quiz, $owner->id));
    }

    public function test_arabic_slug_is_never_empty(): void
    {
        $slug = Slug::make('دورة الرياضيات');
        $this->assertNotSame('', $slug);
        $unique = Slug::unique('دورة الرياضيات', fn () => false);
        $this->assertNotSame('', $unique);
    }

    public function test_course_and_lesson_can_access(): void
    {
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $preview = $this->makeLesson($course, ['is_preview' => true]);
        $paid = $this->makeLesson($course, ['slug' => 'paid-access', 'order_index' => 2]);

        $access = app(LessonAccessService::class);
        $this->assertTrue($access->canReadLesson(null, $preview));
        $this->assertFalse($access->canReadLesson(null, $paid));
        $this->assertFalse($access->canAccessCourse($student, $course));
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'academic_year' => '2026/2027', 'enrolled_at' => now()]);
        $this->assertTrue($access->canAccessCourse($student, $course));
        $this->assertTrue($access->canReadLesson($student, $paid));
    }

    public function test_media_service_stores_image_on_fake_disk(): void
    {
        Storage::fake('public');
        $teacher = $this->makeUser('teacher');
        $this->actingAs($teacher);
        $file = UploadedFile::fake()->image('cover.jpg', 200, 200);
        $media = app(\App\Services\MediaService::class)->upload($file, [
            'title' => 'Cover',
            'uploaded_by' => $teacher->id,
        ]);

        $this->assertSame('image', $media->type);
        $this->assertGreaterThan(0, $media->file_size);
        Storage::disk('public')->assertExists($media->file_path);
    }
}
