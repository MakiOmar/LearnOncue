<?php

namespace Tests\Feature;

use App\Models\CourseTranslation;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TranslationApiReadTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_course_list_includes_translation_envelope_from_translation_rows(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher, [
            'title' => 'عربي',
            'translations' => [
                'ar' => ['title' => 'عربي', 'description' => 'وصف'],
                'en' => ['title' => 'English title'],
            ],
        ]);

        $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.data.0.translation.requested_locale', 'en')
            ->assertJsonPath('data.data.0.translation.resolved_locale', 'en')
            ->assertJsonPath('data.data.0.translation.is_fallback', false)
            ->assertJsonPath('data.data.0.title', 'English title');
    }

    public function test_course_list_omits_records_missing_the_requested_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher, [
            'language_code' => 'ar',
            'title' => 'عربي فقط',
            'translations' => ['ar' => ['title' => 'عربي فقط']],
        ]);

        $this->getJson('/api/courses?locale=en')
            ->assertOk()
            ->assertJsonPath('data.data', []);
    }

    public function test_stored_translations_are_the_only_source_for_a_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher);

        CourseTranslation::where('course_id', $course->id)->where('locale', 'en')->update([
            'title' => 'Table English',
        ]);

        $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.data.0.title', 'Table English');
    }

    public function test_educational_stages_include_translation_metadata(): void
    {
        $this->getJson('/api/educational-stages', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    ['translation' => ['requested_locale', 'resolved_locale', 'is_fallback', 'available_locales']],
                ],
            ]);
    }

    public function test_course_list_resolves_nested_taxonomy_for_content_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $tax = $this->taxonomy();
        $tax['stage']->translations()->updateOrCreate(['locale' => 'ar'], ['name' => 'مرحلة عربية']);
        $tax['stage']->translations()->updateOrCreate(['locale' => 'en'], ['name' => 'Stage EN']);
        $tax['subject']->translations()->updateOrCreate(['locale' => 'ar'], ['name' => 'مادة عربية']);
        $tax['subject']->translations()->updateOrCreate(['locale' => 'en'], ['name' => 'Subject EN']);
        $course = $this->makeCourse($teacher, [
            'status' => 'published',
            'published_at' => now(),
            'translations' => [
                'ar' => ['title' => 'دورة'],
                'en' => ['title' => 'Course EN'],
            ],
        ]);

        $response = $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])->assertOk();
        $row = collect($response->json('data.data'))->firstWhere('id', $course->id);
        $this->assertSame('Course EN', $row['title'] ?? null);
        $this->assertSame('Stage EN', $row['educational_stage']['name'] ?? null);
        $this->assertSame('Subject EN', $row['subject']['name'] ?? null);
    }

    public function test_subject_list_resolves_nested_stage_for_content_locale(): void
    {
        $tax = $this->taxonomy();
        $tax['stage']->translations()->updateOrCreate(['locale' => 'en'], ['name' => 'Stage EN']);

        $tax['subject']->educationalStages()->syncWithoutDetaching([$tax['stage']->id]);

        $response = $this->getJson('/api/subjects', ['X-Content-Locale' => 'en'])->assertOk();
        $subject = collect($response->json('data'))->firstWhere('id', $tax['subject']->id);
        $this->assertSame('Stage EN', $subject['educational_stage']['name'] ?? null);
        $this->assertSame('Stage EN', $subject['educational_stages'][0]['name'] ?? null);
    }

    public function test_featured_courses_resolve_title_for_content_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher, [
            'status' => 'published',
            'published_at' => now(),
            'is_featured' => true,
            'translations' => [
                'ar' => ['title' => 'دورة مميزة'],
                'en' => ['title' => 'Featured EN'],
            ],
        ]);

        $this->getJson('/api/courses/featured', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Featured EN');
    }

    public function test_course_show_resolves_nested_taxonomy_for_content_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $tax = $this->taxonomy();
        $tax['stage']->translations()->updateOrCreate(['locale' => 'ar'], ['name' => 'مرحلة عربية']);
        $tax['stage']->translations()->updateOrCreate(['locale' => 'en'], ['name' => 'Stage EN']);
        $tax['subject']->translations()->updateOrCreate(['locale' => 'ar'], ['name' => 'مادة عربية']);
        $tax['subject']->translations()->updateOrCreate(['locale' => 'en'], ['name' => 'Subject EN']);
        $course = $this->makeCourse($teacher, [
            'status' => 'published',
            'published_at' => now(),
            'translations' => [
                'ar' => ['title' => 'دورة'],
                'en' => ['title' => 'Course EN'],
            ],
        ]);

        $this->getJson("/api/courses/{$course->id}", ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.educational_stage.translation.resolved_locale', 'en')
            ->assertJsonPath('data.educational_stage.name', 'Stage EN')
            ->assertJsonPath('data.subject.name', 'Subject EN');
    }

    public function test_quiz_show_includes_question_translation_block(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, ['language_code' => 'ar']);
        $lesson = $this->makeLesson($course);
        $quiz = $this->makeQuiz($course, $lesson, [
            'translations' => [
                'ar' => ['title' => 'اختبار'],
                'en' => ['title' => 'Quiz EN'],
            ],
        ]);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'سؤال',
            'type' => 'multiple_choice',
            'points' => 1,
            'order_index' => 1,
        ]);
        $question->translations()->create(['locale' => 'ar', 'question' => 'سؤال']);
        $question->translations()->create(['locale' => 'en', 'question' => 'Question EN']);
        $option = QuizOption::create([
            'question_id' => $question->id,
            'option_text' => 'أ',
            'order_index' => 1,
        ]);
        $option->translations()->create(['locale' => 'en', 'option_text' => 'Option EN']);
        $option->translations()->create(['locale' => 'ar', 'option_text' => 'أ']);

        Sanctum::actingAs($teacher);

        $this->getJson("/api/quizzes/{$quiz->id}", ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.translation.resolved_locale', 'en')
            ->assertJsonPath('data.questions.0.translation.resolved_locale', 'en')
            ->assertJsonPath('data.questions.0.question', 'Question EN');
    }
}
