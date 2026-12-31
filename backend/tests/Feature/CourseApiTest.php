<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_pagination_and_course_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher);

        $response = $this->getJson('/api/courses')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'current_page',
                    'data' => [
                        [
                            'id',
                            'title',
                            'slug',
                            'status',
                            'instructor',
                            'educational_stage',
                            'school_type',
                            'level',
                            'subject',
                        ],
                    ],
                    'per_page',
                    'total',
                ],
            ]);

        $this->assertArrayNotHasKey('data', $response->json('data.data.0'));
        $this->assertArrayNotHasKey('meta', $response->json('data'));
    }

    public function test_featured_related_and_show_keep_course_keys_without_resource_wrapping(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['is_featured' => true]);
        $this->makeCourse($teacher, ['slug' => 'related-course']);

        $featured = $this->getJson('/api/courses/featured')->assertOk();
        $featured->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $course->id);
        $this->assertArrayNotHasKey('data', $featured->json('data.0'));

        $related = $this->getJson('/api/courses/related?course_id='.$course->id)->assertOk();
        $related->assertJsonPath('success', true);
        $this->assertIsArray($related->json('data'));
        $this->assertArrayNotHasKey('current_page', $related->json('data'));

        $show = $this->getJson('/api/courses/'.$course->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $course->id)
            ->assertJsonPath('data.slug', $course->slug);
        $this->assertArrayHasKey('lessons', $show->json('data'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_teacher_can_create_and_update_a_course_with_the_same_payload_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        Sanctum::actingAs($teacher);

        $created = $this->postJson('/api/courses', $this->coursePayload($teacher))->assertCreated();
        $created->assertJsonPath('success', true)
            ->assertJsonPath('data.instructor_id', $teacher->id);
        $this->assertArrayHasKey('slug', $created->json('data'));
        $this->assertArrayNotHasKey('data', $created->json('data'));

        $id = $created->json('data.id');
        $this->putJson('/api/courses/'.$id, [
            'translations' => ['ar' => ['title' => 'محدث']],
        ])->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.title', 'محدث');
    }
}
