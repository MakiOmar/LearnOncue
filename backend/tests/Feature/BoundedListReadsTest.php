<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\Currency;
use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\Level;
use App\Models\SchoolType;
use App\Models\Subject;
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

    public function test_taxonomy_catalog_lists_stay_arrays_and_keep_a_stable_query_count(): void
    {
        $tax = $this->taxonomy();
        $path = $this->withTranslations(EducationalPath::create([
            'name' => 'مسار الاختبار',
            'educational_stage_id' => $tax['stage']->id,
            'path_type' => 'scientific',
            'is_active' => true,
        ]), ['name' => 'مسار الاختبار'], ['name' => 'Test path']);
        $path->levels()->syncWithoutDetaching([$tax['level']->id]);
        $tax['subject']->forceFill([
            'path_id' => $path->id,
            'educational_stage_id' => $tax['stage']->id,
        ])->save();
        $tax['subject']->educationalStages()->syncWithoutDetaching([$tax['stage']->id]);
        $tax['stage']->schoolTypes()->syncWithoutDetaching([$tax['schoolType']->id]);
        $this->seedExtraCatalogRows($tax, $path, 2);

        $publicUrls = [
            '/api/school-types',
            '/api/educational-stages',
            '/api/educational-paths',
            '/api/subjects',
            '/api/levels',
            '/api/levels/by-stage/'.$tax['stage']->id,
            '/api/currencies',
            '/api/currencies/frontend',
        ];

        foreach ($publicUrls as $url) {
            $payload = $this->getJson($url)->assertOk()->json('data');
            $this->assertIsArray($payload, $url.' must keep returning an array');
            $this->assertArrayNotHasKey('current_page', $payload, $url.' must not switch to a paginator envelope');
        }

        $before = [];
        foreach ($publicUrls as $url) {
            $before[$url] = $this->queryCount($url);
        }

        $this->seedExtraCatalogRows($tax, $path, 8, 10);

        foreach ($publicUrls as $url) {
            $this->assertSame(
                $before[$url],
                $this->queryCount($url),
                $url.' query count grew with more matching rows'
            );
        }

        Sanctum::actingAs($this->makeUser('admin'));
        $authUrls = [
            '/api/subjects/by-stage/'.$tax['stage']->id,
            '/api/educational-paths/by-stage/'.$tax['stage']->id,
            '/api/educational-paths/by-level/'.$tax['level']->id,
            '/api/levels/by-number/'.$tax['level']->level_number,
            '/api/educational-stages/by-school-type/'.$tax['schoolType']->id,
        ];

        foreach ($authUrls as $url) {
            $payload = $this->getJson($url)->assertOk()->json('data');
            $this->assertIsArray($payload, $url.' must keep returning an array');
        }

        $authBefore = [];
        foreach ($authUrls as $url) {
            $authBefore[$url] = $this->queryCount($url);
        }

        $this->seedExtraCatalogRows($tax, $path, 8, 30);

        foreach ($authUrls as $url) {
            $this->assertSame(
                $authBefore[$url],
                $this->queryCount($url),
                $url.' query count grew with more matching rows'
            );
        }
    }

    public function test_taxonomy_catalog_lists_honor_the_catalog_cap(): void
    {
        config(['pagination.catalog_max' => 2]);
        $tax = $this->taxonomy();
        $path = $this->withTranslations(EducationalPath::create([
            'name' => 'مسار الحد',
            'educational_stage_id' => $tax['stage']->id,
            'path_type' => 'scientific',
            'is_active' => true,
        ]), ['name' => 'مسار الحد'], ['name' => 'Cap path']);
        $this->seedExtraCatalogRows($tax, $path, 4);

        $this->assertCount(2, $this->getJson('/api/levels/by-stage/'.$tax['stage']->id)->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/subjects')->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/educational-paths')->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/currencies')->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/currencies/frontend')->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/educational-stages')->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/school-types')->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/levels')->assertOk()->json('data'));

        Sanctum::actingAs($this->makeUser('admin'));
        $this->assertCount(2, $this->getJson('/api/subjects/by-stage/'.$tax['stage']->id)->assertOk()->json('data'));
        $this->assertCount(2, $this->getJson('/api/educational-paths/by-stage/'.$tax['stage']->id)->assertOk()->json('data'));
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

    private function seedExtraCatalogRows(array $tax, EducationalPath $path, int $count, int $offset = 0): void
    {
        $nextLevel = ((int) Level::query()->max('level_number')) + 1;

        for ($i = 0; $i < $count; $i++) {
            $n = $offset + $i + 1;
            $this->withTranslations(Level::create([
                'name' => 'مستوى إضافي '.$n,
                'educational_stage_id' => $tax['stage']->id,
                'level_number' => $nextLevel + $i,
                'sort_order' => $nextLevel + $i,
                'is_active' => true,
            ]), ['name' => 'مستوى إضافي '.$n], ['name' => 'Extra level '.$n]);

            $subject = $this->withTranslations(Subject::create([
                'name' => 'مادة إضافية '.$n,
                'code' => 'EXT-'.$n,
                'sort_order' => $n,
                'is_active' => true,
            ]), ['name' => 'مادة إضافية '.$n], ['name' => 'Extra subject '.$n]);
            $subject->forceFill([
                'path_id' => $path->id,
                'educational_stage_id' => $tax['stage']->id,
            ])->save();
            $subject->educationalStages()->syncWithoutDetaching([$tax['stage']->id]);

            $extraPath = $this->withTranslations(EducationalPath::create([
                'name' => 'مسار إضافي '.$n,
                'educational_stage_id' => $tax['stage']->id,
                'path_type' => 'scientific',
                'is_active' => true,
            ]), ['name' => 'مسار إضافي '.$n], ['name' => 'Extra path '.$n]);
            $extraPath->levels()->syncWithoutDetaching([$tax['level']->id]);

            $extraStage = $this->withTranslations(EducationalStage::create([
                'name' => 'مرحلة إضافية '.$n,
                'age_min' => 6,
                'age_max' => 12,
                'sort_order' => 20 + $n,
                'is_active' => true,
                'education_type' => 'k12',
            ]), ['name' => 'مرحلة إضافية '.$n], ['name' => 'Extra stage '.$n]);
            $extraStage->schoolTypes()->syncWithoutDetaching([$tax['schoolType']->id]);

            $this->withTranslations(SchoolType::create([
                'name' => 'نوع مدرسة '.$n,
                'category' => 'National',
                'teaching_language' => 'Arabic',
                'is_active' => true,
                'sort_order' => 10 + $n,
            ]), ['name' => 'نوع مدرسة '.$n], ['name' => 'School type '.$n]);

            $currency = Currency::create([
                'code' => 'Q'.str_pad((string) $n, 2, '0', STR_PAD_LEFT),
                'name' => 'عملة '.$n,
                'symbol' => 'Q',
                'position' => 'before',
                'decimal_places' => 2,
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'is_active' => true,
                'sort_order' => 50 + $n,
            ]);
            $this->withTranslations($currency, ['name' => 'عملة '.$n, 'symbol' => 'Q'], ['name' => 'Currency '.$n, 'symbol' => 'Q']);
        }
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
