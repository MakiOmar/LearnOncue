<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class LessonApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_admin_list_keeps_the_envelope_pagination_and_lesson_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $this->makeLesson($course);
        Sanctum::actingAs($this->makeUser('admin'));

        $response = $this->getJson('/api/lessons')->assertOk();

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
                            'type',
                            'course_id',
                            'status',
                        ],
                    ],
                    'per_page',
                    'total',
                ],
            ]);

        $this->assertArrayNotHasKey('data', $response->json('data.data.0'));
        $this->assertArrayNotHasKey('meta', $response->json('data'));
    }

    public function test_course_lessons_and_preview_show_keep_lesson_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course, ['is_preview' => true, 'slug' => 'preview-lesson']);
        Sanctum::actingAs($teacher);

        $list = $this->getJson('/api/courses/'.$course->id.'/lessons')->assertOk();
        $list->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $lesson->id);
        $this->assertArrayNotHasKey('data', $list->json('data.0'));
        $this->assertArrayNotHasKey('current_page', $list->json('data'));

        $show = $this->getJson('/api/lessons/'.$lesson->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $lesson->id)
            ->assertJsonPath('data.slug', $lesson->slug);
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_teacher_can_create_and_update_a_lesson_with_the_same_payload_keys(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['status' => 'draft', 'published_at' => null]);
        Sanctum::actingAs($teacher);

        $created = $this->postJson('/api/courses/'.$course->id.'/lessons', [
            'translations' => ['ar' => ['title' => 'الدرس الأول', 'content' => 'نص']],
            'type' => 'text',
        ])->assertCreated();

        $created->assertJsonPath('success', true);
        $this->assertSame($course->id, (int) $created->json('data.course_id'));
        $this->assertArrayHasKey('slug', $created->json('data'));
        $this->assertArrayNotHasKey('data', $created->json('data'));

        $id = $created->json('data.id');
        $this->putJson('/api/courses/'.$course->id.'/lessons/'.$id, [
            'translations' => ['ar' => ['title' => 'محدث الدرس']],
        ])->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.title', 'محدث الدرس');
    }
}
