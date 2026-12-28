<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TranslationDataAuditCommandTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_audit_json_includes_course_column_counts_after_fixture_data(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);

        $this->assertDatabaseHas('courses', ['id' => $course->id]);

        $exitCode = Artisan::call('translations:audit', ['--json' => true]);
        $this->assertSame(0, $exitCode);

        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey('rows', $payload);
        $this->assertNotEmpty($payload['rows']);

        $titleAr = collect($payload['rows'])->first(
            fn (array $row) => $row['table'] === 'courses' && $row['column'] === 'title_ar'
        );
        $this->assertNotNull($titleAr);
        $this->assertGreaterThanOrEqual(1, $titleAr['total_rows']);
        $this->assertGreaterThanOrEqual(0, $titleAr['non_empty']);
    }

    public function test_audit_table_output_lists_known_entities(): void
    {
        $this->makeCourse($this->makeUser('teacher'));

        $exitCode = Artisan::call('translations:audit');
        $this->assertSame(0, $exitCode);

        $output = Artisan::output();
        $this->assertStringContainsString('courses', $output);
        $this->assertStringContainsString('quiz_questions', $output);
        $this->assertStringContainsString('educational_stages', $output);
    }
}