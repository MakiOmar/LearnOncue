<?php

namespace Tests\Feature;

use App\Models\CourseTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TranslationApiReadTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_course_list_includes_translation_envelope_from_legacy_columns(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'title' => 'Base',
            'title_ar' => 'عربي',
            'title_en' => 'English title',
            'description_ar' => 'وصف',
        ]);

        $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.data.0.translation.requested_locale', 'en')
            ->assertJsonPath('data.data.0.translation.resolved_locale', 'en')
            ->assertJsonPath('data.data.0.translation.is_fallback', false)
            ->assertJsonPath('data.data.0.title', 'English title');
    }

    public function test_course_list_falls_back_to_instructional_language(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher, [
            'language_code' => 'ar',
            'title_ar' => 'عربي فقط',
            'title_en' => null,
        ]);

        $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.data.0.translation.is_fallback', true)
            ->assertJsonPath('data.data.0.translation.resolved_locale', 'ar')
            ->assertJsonPath('data.data.0.title', 'عربي فقط');
    }

    public function test_stored_translations_override_legacy_for_same_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'title_en' => 'Legacy English',
        ]);

        CourseTranslation::create([
            'course_id' => $course->id,
            'locale' => 'en',
            'title' => 'Table English',
            'description' => null,
        ]);

        $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.data.0.title', 'Table English');
    }
}