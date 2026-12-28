<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseTranslation;
use App\Models\SiteLanguage;
use App\Support\ActiveSiteLocales;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TranslationApiWriteTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_course_update_upserts_nested_translations_without_wiping_other_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        Sanctum::actingAs($teacher);

        $create = $this->postJson('/api/courses', $this->coursePayload($teacher, [
            'title_ar' => 'عنوان عربي',
            'title_en' => 'Original EN',
        ]))->assertCreated();

        $courseId = $create->json('data.id');

        CourseTranslation::where('course_id', $courseId)->where('locale', 'ar')->update([
            'title' => 'جدول عربي',
        ]);

        $this->putJson("/api/courses/{$courseId}", [
            'translations' => [
                'en' => ['title' => 'Updated via nested', 'description' => 'EN body'],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('course_translations', [
            'course_id' => $courseId,
            'locale' => 'en',
            'title' => 'Updated via nested',
            'description' => 'EN body',
        ]);

        $this->assertDatabaseHas('course_translations', [
            'course_id' => $courseId,
            'locale' => 'ar',
            'title' => 'جدول عربي',
        ]);

        $course = Course::findOrFail($courseId);
        $this->assertSame('Updated via nested', $course->title_en);
    }

    public function test_legacy_field_write_still_populates_translation_rows(): void
    {
        $teacher = $this->makeUser('teacher');
        Sanctum::actingAs($teacher);

        $create = $this->postJson('/api/courses', $this->coursePayload($teacher))->assertCreated();
        $courseId = $create->json('data.id');

        $this->putJson("/api/courses/{$courseId}", [
            'title_en' => 'Legacy write English',
            'description_en' => 'Legacy desc',
        ])->assertOk();

        $this->assertDatabaseHas('course_translations', [
            'course_id' => $courseId,
            'locale' => 'en',
            'title' => 'Legacy write English',
            'description' => 'Legacy desc',
        ]);
    }

    public function test_inactive_locale_in_nested_translations_is_rejected(): void
    {
        $teacher = $this->makeUser('teacher');
        Sanctum::actingAs($teacher);

        $create = $this->postJson('/api/courses', $this->coursePayload($teacher))->assertCreated();
        $courseId = $create->json('data.id');

        $this->putJson("/api/courses/{$courseId}", [
            'translations' => [
                'xx' => ['title' => 'Nope'],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['translations']);
    }

    public function test_legacy_english_field_rejected_when_english_is_inactive(): void
    {
        $english = SiteLanguage::query()->where('code', 'en')->first();
        $this->assertNotNull($english);
        $english->update(['is_active' => false]);
        ActiveSiteLocales::flush();

        $teacher = $this->makeUser('teacher');
        Sanctum::actingAs($teacher);

        $this->postJson('/api/courses', $this->coursePayload($teacher, [
            'title_en' => 'Should not persist',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['translations']);

        $this->assertDatabaseMissing('course_translations', [
            'locale' => 'en',
            'title' => 'Should not persist',
        ]);
    }
}