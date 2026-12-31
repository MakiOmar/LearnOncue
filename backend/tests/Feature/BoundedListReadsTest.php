<?php

namespace Tests\Feature;

use App\Models\Content;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class BoundedListReadsTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_growing_list_reads_are_paginated_and_keep_a_stable_query_count(): void
    {
        $tax = $this->taxonomy();
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $teacher->educationalStages()->attach($tax['stage']->id);
        $teacher->subjects()->attach($tax['subject']->id);
        $student->educationalStages()->attach($tax['stage']->id);
        $student->subjects()->attach($tax['subject']->id);
        $this->makePublishedContent($teacher, $tax, 'First item');
        $this->makeCourse($teacher);
        $course = $this->makeCourse($teacher);
        $this->makeLesson($course);

        Sanctum::actingAs($admin);

        $urls = [
            '/api/users/teachers/by-stage/'.$tax['stage']->id,
            '/api/users/teachers/by-subject/'.$tax['subject']->id,
            '/api/users/students/by-stage/'.$tax['stage']->id,
            '/api/users/students/by-subject/'.$tax['subject']->id,
            '/api/content/by-subject/'.$tax['subject']->id,
            '/api/content/by-stage/'.$tax['stage']->id,
            '/api/lessons/by-type/text',
            '/api/courses/by-instructor/'.$teacher->id,
        ];

        foreach ($urls as $url) {
            $this->getJson($url)
                ->assertOk()
                ->assertJsonPath('data.current_page', 1)
                ->assertJsonPath('data.per_page', 15);
            $this->assertIsArray($this->getJson($url)->json('data.data'));
        }

        $before = [];
        foreach ($urls as $url) {
            $before[$url] = $this->queryCount($url);
        }

        for ($i = 0; $i < 8; $i++) {
            $extraTeacher = $this->makeUser('teacher');
            $extraTeacher->educationalStages()->attach($tax['stage']->id);
            $extraTeacher->subjects()->attach($tax['subject']->id);
            $extraStudent = $this->makeUser('student');
            $extraStudent->educationalStages()->attach($tax['stage']->id);
            $extraStudent->subjects()->attach($tax['subject']->id);
            $this->makePublishedContent($teacher, $tax, 'Item '.$i);
            $extraCourse = $this->makeCourse($teacher);
            $this->makeLesson($extraCourse, ['order_index' => $i + 2]);
        }

        foreach ($urls as $url) {
            $this->assertSame(
                $before[$url],
                $this->queryCount($url),
                $url.' query count grew with more matching rows'
            );
        }

        $this->getJson('/api/users/students/by-stage/'.$tax['stage']->id.'?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.per_page', 10);
        $this->assertGreaterThanOrEqual(9, $this->getJson('/api/users/students/by-stage/'.$tax['stage']->id.'?per_page=10')->json('data.total'));
    }

    public function test_student_cannot_list_users_by_stage_or_subject(): void
    {
        $tax = $this->taxonomy();
        Sanctum::actingAs($this->makeUser('student'));

        $this->getJson('/api/users/students/by-stage/'.$tax['stage']->id)->assertForbidden();
        $this->getJson('/api/users/teachers/by-subject/'.$tax['subject']->id)->assertForbidden();
    }

    public function test_guest_cannot_read_bounded_catalog_lists(): void
    {
        $tax = $this->taxonomy();

        $this->getJson('/api/content/by-subject/'.$tax['subject']->id)->assertUnauthorized();
        $this->getJson('/api/lessons/by-type/text')->assertUnauthorized();
        $this->getJson('/api/courses/by-instructor/1')->assertUnauthorized();
    }

    private function makePublishedContent($teacher, array $tax, string $title): Content
    {
        $content = Content::create([
            'subject_id' => $tax['subject']->id,
            'educational_stage_id' => $tax['stage']->id,
            'teacher_id' => $teacher->id,
            'teaching_language' => 'Arabic',
            'status' => 'published',
        ]);

        return $this->withTranslations(
            $content,
            ['title' => $title, 'description' => $title],
            ['title' => $title, 'description' => $title],
        );
    }

    private function queryCount(string $url): int
    {
        $this->getJson($url)->assertOk();
        $this->app->forgetScopedInstances();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
