<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class LocaleListingTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_public_show_returns_404_when_locale_content_is_missing(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'title' => 'عربي فقط',
            'title_ar' => 'عربي فقط',
            'title_en' => null,
        ]);

        $this->getJson('/api/courses/'.$course->id.'?locale=en')->assertNotFound();
        $this->getJson('/api/courses/'.$course->id.'?locale=ar')->assertOk();
    }

    public function test_teacher_mine_list_keeps_courses_missing_the_requested_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'title' => 'عربي فقط',
            'title_ar' => 'عربي فقط',
            'title_en' => null,
        ]);
        Sanctum::actingAs($teacher);

        $this->getJson('/api/courses?mine=1&locale=en')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $course->id);
    }
}
