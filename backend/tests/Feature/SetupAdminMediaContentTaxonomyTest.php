<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class SetupAdminMediaContentTaxonomyTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_setup_lock_and_settings(): void
    {
        $this->getJson('/api/setup/status')->assertOk()->assertJsonPath('data.install_completed', false);
        $this->postJson('/api/setup', [
            'admin_name' => 'Admin',
            'admin_email' => 'owner@test.com',
            'admin_password' => 'password',
            'admin_password_confirmation' => 'password',
            'translations' => [
                'ar' => ['site_name' => 'تعلم'],
                'en' => ['site_name' => 'LearnOnCue'],
            ],
        ])->assertCreated();
        $this->postJson('/api/setup', [
            'admin_name' => 'Admin2',
            'admin_email' => 'owner2@test.com',
            'admin_password' => 'password',
            'admin_password_confirmation' => 'password',
            'translations' => ['ar' => ['site_name' => 'Other']],
        ])->assertStatus(409);
        $this->assertSame(1, User::where('role', 'admin')->count());

        $admin = User::where('email', 'owner@test.com')->first();
        Sanctum::actingAs($admin);
        $this->putJson('/api/settings', [
            'translations' => [
                'ar' => [
                    'site_name' => 'منصة جديدة',
                    'site_tagline' => 'شعار جديد',
                    'hero_title' => 'عنوان جديد',
                    'footer_text' => 'تذييل',
                ],
            ],
            'accent_color' => '#0D9488',
            'mobile_logo_url' => 'https://cdn.example.test/mobile-logo.svg',
            'social_youtube' => 'https://youtube.com/example',
            'contact_email' => 'hidden@example.com',
        ])->assertOk();
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.contact_email', 'hidden@example.com');

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/settings?locale=ar')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.site_name', 'منصة جديدة')
            ->assertJsonPath('data.site_tagline', 'شعار جديد')
            ->assertJsonPath('data.accent_color', '#0D9488')
            ->assertJsonPath('data.hero_title', 'عنوان جديد')
            ->assertJsonPath('data.footer_text', 'تذييل')
            ->assertJsonPath('data.social_youtube', 'https://youtube.com/example')
            ->assertJsonPath('data.mobile_logo_url', 'https://cdn.example.test/mobile-logo.svg')
            ->assertJsonPath('data.search_indexing_enabled', true)
            ->assertJsonMissingPath('data.contact_email');

        Sanctum::actingAs($admin);
        $this->putJson('/api/settings', [
            'search_indexing_enabled' => false,
        ])->assertOk()->assertJsonPath('data.search_indexing_enabled', false);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('data.search_indexing_enabled', false);
    }

    public function test_setup_refuses_when_an_admin_already_exists(): void
    {
        $this->seedWorld();
        $this->makeUser('admin', ['email' => 'existing-admin@test.com']);
        $this->postJson('/api/setup', [
            'admin_name' => 'Admin3',
            'admin_email' => 'owner3@test.com',
            'admin_password' => 'password',
            'admin_password_confirmation' => 'password',
            'translations' => ['ar' => ['site_name' => 'Other']],
        ])->assertStatus(409);
    }

    public function test_existing_feature_admin_taxonomy_media_content_and_upgrade(): void
    {
        $this->seedWorld();
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $legacy = $this->makeUser('admin', ['email' => 'legacy@test.com']);

        $this->getJson('/api/school-types')->assertOk();
        $this->getJson('/api/educational-stages')->assertOk();
        $this->getJson('/api/educational-paths')->assertOk();
        $this->getJson('/api/subjects')->assertOk();
        $this->getJson('/api/levels')->assertOk();
        $this->getJson('/api/languages')->assertOk();
        $this->getJson('/api/languages/default')->assertOk();
        $this->getJson('/api/currencies')->assertOk();
        $this->getJson('/api/currencies/frontend')->assertOk();

        Sanctum::actingAs($teacher);
        $this->postJson('/api/school-types', ['translations' => ['ar' => ['name' => 'س']]])->assertStatus(403);
        $this->getJson('/api/users')->assertStatus(403);

        Sanctum::actingAs($admin);
        $this->postJson('/api/subjects', [
            'translations' => [
                'ar' => ['name' => 'رياضيات'],
                'en' => ['name' => 'Math'],
            ],
        ]);
        $this->getJson('/api/users')->assertOk();
        $created = $this->postJson('/api/users', [
            'name' => 'New',
            'email' => 'newuser@test.com',
            'password' => 'password',
            'role' => 'student',
        ])->assertCreated();
        $userId = $created->json('data.id') ?? $created->json('data.user.id');
        if ($userId) {
            $this->putJson('/api/users/'.$userId, ['name' => 'Updated'])->assertOk();
            $this->postJson('/api/users/'.$userId.'/deactivate')->assertOk();
            $this->deleteJson('/api/users/'.$userId)->assertOk();
        }
        $this->getJson('/api/dashboard/admin-stats')->assertOk();
        $this->postJson('/api/languages', [
            'code' => 'fr',
            'name' => 'French',
            'native_name' => 'Francais',
        ])->assertCreated();
        $this->postJson('/api/currencies', [
            'code' => 'USD',
            'translations' => [
                'ar' => ['name' => 'دولار', 'symbol' => '$'],
                'en' => ['name' => 'US Dollar', 'symbol' => '$'],
            ],
            'position' => 'before',
        ]);

        Storage::fake('public');
        Sanctum::actingAs($student);
        $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('s.jpg')])->assertStatus(403);

        Sanctum::actingAs($teacher);
        $upload = $this->post('/api/media/upload', ['file' => UploadedFile::fake()->image('t.jpg'), 'title' => 'T']);
        $upload->assertCreated();
        $mediaId = $upload->json('data.id');
        $this->getJson('/api/media/'.$mediaId)->assertOk();
        $this->putJson('/api/media/'.$mediaId, ['title' => 'Updated'])->assertOk();
        $folder = $this->postJson('/api/media/folders', ['name' => 'Folder A'])->assertCreated();
        $this->getJson('/api/media/folders/list')->assertOk();
        $this->deleteJson('/api/media/'.$mediaId)->assertOk();

        $tax = $this->taxonomy();
        $content = $this->postJson('/api/content', [
            'translations' => [
                'ar' => ['title' => 'درس محتوى', 'description' => 'نص المحتوى'],
            ],
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'teaching_language' => 'Arabic',
            'status' => 'published',
        ]);
        if ($content->status() === 201 || $content->status() === 200) {
            $contentId = $content->json('data.id');
            $this->getJson('/api/content/'.$contentId)->assertOk();
            $this->getJson('/api/content/search?q=درس')->assertOk();
            $this->getJson('/api/content/by-subject/'.$tax['subject']->id)->assertOk();
            $this->getJson('/api/content/by-stage/'.$tax['stage']->id)->assertOk();
            $this->putJson('/api/content/'.$contentId, ['translations' => ['ar' => ['title' => 'محدث']]])->assertOk();
            $this->deleteJson('/api/content/'.$contentId)->assertOk();
        } else {
            $content->assertSuccessful();
        }

        $legacy->update(['role' => 'student', 'is_active' => false]);
        Sanctum::actingAs($legacy->fresh());
        $this->getJson('/api/users')->assertStatus(403);

        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $lesson = $this->makeLesson($course, ['is_free' => true]);
        $course->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'enrolled_at' => now()]);
        Sanctum::actingAs($student);
        $this->getJson('/api/lessons/'.$lesson->id)->assertOk();
    }
}
