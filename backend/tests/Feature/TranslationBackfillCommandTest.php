<?php

namespace Tests\Feature;

use App\Models\CourseTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TranslationBackfillCommandTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_backfill_creates_course_translation_rows_from_legacy_columns(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'title_en' => 'English title',
            'description_en' => 'English description',
        ]);

        $this->assertDatabaseMissing('course_translations', [
            'course_id' => $course->id,
            'locale' => 'en',
        ]);

        $this->artisan('translations:backfill', ['--entity' => 'courses'])
            ->assertSuccessful();

        $this->assertDatabaseHas('course_translations', [
            'course_id' => $course->id,
            'locale' => 'en',
            'title' => 'English title',
            'description' => 'English description',
        ]);
    }

    public function test_dry_run_does_not_insert_rows(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['title_en' => 'Only EN']);

        $this->artisan('translations:backfill', ['--entity' => 'courses', '--dry-run' => true])
            ->assertSuccessful();

        $this->assertSame(0, CourseTranslation::where('course_id', $course->id)->count());
    }
}