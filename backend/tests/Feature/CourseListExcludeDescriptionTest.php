<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseListExcludeDescriptionTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_course_index_with_exclude_description_omits_description_fields(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher, [
            'description' => 'Full description body',
            'description_ar' => 'وصف كامل',
        ]);

        $response = $this->getJson('/api/courses?exclude_description=1')->assertOk();

        $row = $response->json('data.data.0');
        $this->assertNotNull($row);
        $this->assertArrayNotHasKey('description', $row);
        $this->assertArrayNotHasKey('html_description', $row);
        $this->assertArrayNotHasKey('description_ar', $row);
        $this->assertArrayNotHasKey('description_en', $row);
        if (isset($row['translation']) && is_array($row['translation'])) {
            $this->assertArrayNotHasKey('description', $row['translation']);
        }
    }
}