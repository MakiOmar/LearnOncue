<?php

namespace Tests\Feature;

use App\Models\Content;
use App\Models\CourseEnrollment;
use App\Models\CoursePurchase;
use App\Models\Currency;
use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\HomepageSection;
use App\Models\Level;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Payment;
use App\Models\PaymentRequest;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SchoolType;
use App\Models\SiteSetting;
use App\Models\Subject;
use Database\Seeders\HomepageChromeSeeder;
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
        config([
            'http-rate-limits.api_per_minute' => 1000,
            'http-rate-limits.public_per_minute' => 1000,
        ]);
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

    public function test_public_list_reads_keep_a_stable_query_count(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['is_featured' => true]);
        $this->makeCourse($teacher, ['is_featured' => true]);

        $urls = [
            '/api/courses',
            '/api/courses/featured',
            '/api/courses/related?course_id='.$course->id,
            '/api/teachers',
            '/api/languages',
            '/api/languages/rtl',
            '/api/languages/ltr',
        ];

        foreach ($urls as $url) {
            $this->getJson($url)->assertOk();
        }

        $before = [];
        foreach ($urls as $url) {
            $before[$url] = $this->queryCount($url);
        }

        for ($i = 0; $i < 6; $i++) {
            $this->makeUser('teacher');
            $this->makeCourse($teacher, ['is_featured' => true]);
        }

        $this->assertStableQueryCounts($before);
        $this->assertGreaterThanOrEqual(2, count($this->getJson('/api/courses')->assertOk()->json('data.data')));
        $this->assertGreaterThanOrEqual(2, count($this->getJson('/api/teachers')->assertOk()->json('data')));
    }

    public function test_admin_list_reads_keep_a_stable_query_count(): void
    {
        $this->seedAcademicYear();
        $tax = $this->taxonomy();
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);
        $lesson = $this->makeLesson($course);
        $quiz = $this->makeQuiz($course, $lesson);
        QuizQuestion::create(['quiz_id' => $quiz->id, 'question' => 'Explain', 'type' => 'essay', 'points' => 10]);
        $this->makePublishedContent($teacher, $tax, 'First item');
        $this->enrollStudent($student, $course);
        $this->makeMedia($admin);
        $this->makePaymentRequest($student, $course, 'admin-ref-1');
        $this->makePurchase($student, $course);
        $this->makePurchase($student, $this->makeCourse($teacher), ['payment_status' => 'paid_needs_review']);
        $this->makePayment($student, $course, 1);
        $this->makeEssayAttempt($student, $quiz);
        MediaFolder::create([
            'name' => 'Library',
            'slug' => 'library',
            'created_by' => $admin->id,
            'order' => 1,
        ]);

        Sanctum::actingAs($admin);

        $urls = [
            '/api/users',
            '/api/content',
            '/api/content/search?q=item',
            '/api/lessons',
            '/api/lessons/by-course/'.$course->id,
            '/api/courses/'.$course->id.'/lessons',
            '/api/quizzes',
            '/api/quizzes/by-course/'.$course->id,
            '/api/quizzes/by-lesson/'.$lesson->id,
            '/api/quizzes/'.$quiz->id.'/all-attempts',
            '/api/media',
            '/api/media/folders/list',
            '/api/payment-requests',
            '/api/essay-queue',
            '/api/admin/payments/needs-review',
            '/api/teacher/fawry-payments',
            '/api/languages?all=1',
            '/api/menus',
            '/api/layout-regions',
            '/api/courses/'.$course->id.'/enrolled-users',
        ];

        foreach ($urls as $url) {
            $this->getJson($url)->assertOk();
        }

        $before = [];
        foreach ($urls as $url) {
            $before[$url] = $this->queryCount($url);
        }

        for ($i = 0; $i < 6; $i++) {
            $extraStudent = $this->makeUser('student');
            $extraCourse = $this->makeCourse($teacher);
            $extraLesson = $this->makeLesson($extraCourse, ['order_index' => $i + 2]);
            $this->makeLesson($course, ['order_index' => $i + 2, 'slug' => 'admin-lesson-'.$i]);
            $this->makeQuiz($extraCourse, $extraLesson);
            $this->makeQuiz($course, $extraLesson);
            $this->makePublishedContent($teacher, $tax, 'Item '.$i);
            $this->enrollStudent($extraStudent, $course);
            $this->makeMedia($admin);
            $this->makePaymentRequest($extraStudent, $extraCourse, 'admin-ref-x-'.$i);
            $this->makePurchase($extraStudent, $course, ['payment_status' => 'paid_needs_review']);
            $this->makePayment($extraStudent, $extraCourse, $i + 2);
            $this->makeEssayAttempt($extraStudent, $quiz);
            MediaFolder::create([
                'name' => 'Folder '.$i,
                'slug' => 'folder-'.$i,
                'created_by' => $admin->id,
                'order' => $i + 2,
            ]);
        }

        $this->assertStableQueryCounts($before);
        $this->getJson('/api/users')->assertOk()->assertJsonPath('data.current_page', 1);
        $this->getJson('/api/content')->assertOk()->assertJsonPath('data.current_page', 1);
        $this->assertIsArray($this->getJson('/api/lessons/by-course/'.$course->id)->assertOk()->json('data'));
    }

    public function test_teacher_and_student_list_reads_keep_a_stable_query_count(): void
    {
        $this->seedAcademicYear();
        $tax = $this->taxonomy();
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
        $this->makeLesson($course);
        $this->makeQuiz($course);
        $this->makePublishedContent($teacher, $tax, 'Teacher item');
        $this->enrollStudent($student, $course);
        $this->makeMedia($teacher);
        $this->makePaymentRequest($student, $course, 'student-ref-1');
        $this->makePurchase($student, $course);

        Sanctum::actingAs($teacher);
        $teacherUrls = [
            '/api/courses?mine=1',
            '/api/dashboard/teacher-students',
            '/api/content',
            '/api/lessons',
            '/api/quizzes',
            '/api/media',
        ];
        foreach ($teacherUrls as $url) {
            $this->getJson($url)->assertOk();
        }
        $teacherBefore = [];
        foreach ($teacherUrls as $url) {
            $teacherBefore[$url] = $this->queryCount($url);
        }

        Sanctum::actingAs($student);
        $studentUrls = [
            '/api/courses?enrolled=1',
            '/api/courses/enrolled',
            '/api/lessons',
            '/api/lessons/by-course/'.$course->id,
            '/api/quizzes',
            '/api/content',
            '/api/payment-requests',
            '/api/payments/purchase-history',
        ];
        foreach ($studentUrls as $url) {
            $this->getJson($url)->assertOk();
        }
        $studentBefore = [];
        foreach ($studentUrls as $url) {
            $studentBefore[$url] = $this->queryCount($url);
        }

        for ($i = 0; $i < 6; $i++) {
            $extraStudent = $this->makeUser('student');
            $extraCourse = $this->makeCourse($teacher, ['pricing_type' => 'free', 'price' => 0]);
            $this->makeLesson($extraCourse, ['order_index' => $i + 2]);
            $this->makeLesson($course, ['order_index' => $i + 2, 'slug' => 'student-lesson-'.$i]);
            $this->makeQuiz($extraCourse);
            $this->makePublishedContent($teacher, $tax, 'Teacher item '.$i);
            $this->enrollStudent($extraStudent, $course);
            $this->enrollStudent($student, $extraCourse);
            $this->makeMedia($teacher);
            $this->makePaymentRequest($student, $extraCourse, 'student-ref-x-'.$i);
            $this->makePurchase($student, $extraCourse);
        }

        Sanctum::actingAs($teacher);
        $this->assertStableQueryCounts($teacherBefore);
        Sanctum::actingAs($student);
        $this->assertStableQueryCounts($studentBefore);
        $this->getJson('/api/courses/enrolled')->assertOk()->assertJsonPath('data.current_page', 1);
        $this->getJson('/api/payments/purchase-history')->assertOk()->assertJsonPath('data.current_page', 1);
    }

    public function test_homepage_section_list_keeps_a_stable_query_count(): void
    {
        $this->seed(HomepageChromeSeeder::class);
        $admin = $this->makeUser('admin');
        Sanctum::actingAs($admin);

        $this->getJson('/api/homepage-sections')
            ->assertOk()
            ->assertJsonPath('data.sections.0.key', 'hero');

        $before = $this->queryCount('/api/homepage-sections');
        $stageIds = EducationalStage::query()->limit(3)->pluck('id')->all();

        for ($i = 0; $i < 6; $i++) {
            HomepageSection::create([
                'key' => 'extra-stages-'.$i,
                'type' => 'stages',
                'sort_order' => 100 + $i,
                'is_visible' => true,
                'config' => [
                    'selection' => [
                        'mode' => 'manual',
                        'record_ids' => $stageIds,
                        'filter' => [],
                        'limit' => null,
                    ],
                ],
            ]);
            HomepageSection::create([
                'key' => 'extra-teachers-'.$i,
                'type' => 'teachers',
                'sort_order' => 200 + $i,
                'is_visible' => true,
                'config' => [
                    'selection' => [
                        'mode' => 'auto',
                        'record_ids' => [],
                        'filter' => ['approved_only' => true],
                        'limit' => 8,
                    ],
                ],
            ]);
        }

        $this->assertSame(
            $before,
            $this->queryCount('/api/homepage-sections'),
            '/api/homepage-sections query count grew with more matching rows'
        );
        $this->assertGreaterThanOrEqual(13, count($this->getJson('/api/homepage-sections')->assertOk()->json('data.sections')));
    }

    public function test_student_cannot_list_homepage_sections(): void
    {
        Sanctum::actingAs($this->makeUser('student'));
        $this->getJson('/api/homepage-sections')->assertForbidden();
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

    /**
     * @param  array<string, int>  $before
     */
    private function assertStableQueryCounts(array $before): void
    {
        foreach ($before as $url => $count) {
            $this->assertSame(
                $count,
                $this->queryCount($url),
                $url.' query count grew with more matching rows'
            );
        }
    }

    private function seedAcademicYear(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => 'current_academic_year'],
            ['value' => '2026/2027'],
        );
    }

    private function enrollStudent($student, $course): void
    {
        CourseEnrollment::query()->firstOrCreate(
            [
                'user_id' => $student->id,
                'course_id' => $course->id,
                'academic_year' => '2026/2027',
            ],
            [
                'status' => 'active',
                'enrolled_at' => now(),
                'level_id' => $student->level_id,
            ],
        );
    }

    private function makeMedia($user): void
    {
        $n = Media::query()->count() + 1;
        Media::create([
            'title' => 'File '.$n,
            'filename' => 'file-'.$n.'.txt',
            'original_filename' => 'file-'.$n.'.txt',
            'file_path' => 'media/file-'.$n.'.txt',
            'disk' => 'public',
            'mime_type' => 'text/plain',
            'type' => 'document',
            'file_size' => 12,
            'uploaded_by' => $user->id,
        ]);
    }

    private function makePaymentRequest($student, $course, string $reference): void
    {
        PaymentRequest::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'status' => 'pending',
            'payment_method' => 'instapay',
            'raw_reference' => $reference,
            'normalized_reference' => strtolower($reference),
            'amount' => 100,
        ]);
    }

    private function makePurchase($student, $course, array $overrides = []): void
    {
        CoursePurchase::create(array_merge([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 100,
            'discount_amount' => 0,
            'final_amount' => 100,
            'currency' => 'EGP',
            'payment_status' => 'completed',
            'payment_method' => 'fawry',
            'purchased_at' => now(),
            'academic_year' => '2026/2027',
            'instructor_id' => $course->instructor_id,
        ], $overrides));
    }

    private function makePayment($student, $course, int $n): void
    {
        Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'gateway' => 'fawry',
            'merchant_ref_num' => 'list-ref-'.$n.'-'.$student->id,
            'amount' => 100,
            'currency' => 'EGP',
            'status' => 'paid',
        ]);
    }

    private function makeEssayAttempt($student, $quiz): void
    {
        QuizAttempt::create([
            'user_id' => $student->id,
            'quiz_id' => $quiz->id,
            'status' => 'completed',
            'completed_at' => now(),
            'answers' => [],
        ]);
    }
}
