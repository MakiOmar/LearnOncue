<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Support\HtmlSanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class HtmlSanitizerTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_script_and_event_handlers_are_removed(): void
    {
        $clean = HtmlSanitizer::sanitize('<p>Safe</p><img src=x onerror="alert(1)"><script>alert(1)</script>');

        $this->assertStringContainsString('Safe', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('<script', $clean);
    }

    public function test_javascript_urls_are_removed(): void
    {
        $clean = HtmlSanitizer::sanitize('<a href="javascript:alert(1)">Go</a><img src="https://cdn.example/a.png" alt="ok">');

        $this->assertStringNotContainsString('javascript:', (string) $clean);
        $this->assertStringContainsString('https://cdn.example/a.png', (string) $clean);
    }

    public function test_escaped_markup_is_not_turned_back_into_tags(): void
    {
        $clean = HtmlSanitizer::sanitize('&lt;img src=x onerror=alert(1)&gt;');

        $this->assertStringNotContainsString('<img', $clean);
        $this->assertStringContainsString('&lt;img', $clean);
    }

    public function test_course_objectives_are_sanitized_on_save_and_read(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'learning_objectives' => ['<img src=x onerror=alert(1)>Learn', '&lt;img src=x onerror=alert(1)&gt;'],
            'description' => '<p>Hello</p><script>alert(1)</script>',
        ]);

        $fresh = Course::find($course->id);
        $this->assertStringNotContainsString('<script', (string) $fresh->description);
        $this->assertStringNotContainsString('onerror', (string) $fresh->clean_learning_objectives[0]);
        $this->assertStringContainsString('Learn', (string) $fresh->clean_learning_objectives[0]);
        $this->assertStringNotContainsString('<img', (string) $fresh->clean_learning_objectives[1]);
    }
}
