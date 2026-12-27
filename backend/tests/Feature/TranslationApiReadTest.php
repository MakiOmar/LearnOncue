<?php

namespace Tests\Feature;

use App\Models\CourseTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_course_list_includes_translation_envelope_from_legacy_columns(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'title' => 'Base',
            'title_ar' => 'عربي',
            'title_en' => 'English title',
            'description_ar' => 'وصف',
        ]);

        $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.data.0.translation.requested_locale', 'en')
            ->assertJsonPath('data.data.0.translation.resolved_locale', 'en')
            ->assertJsonPath('data.data.0.translation.is_fallback', false)
            ->assertJsonPath('data.data.0.title', 'English title');
    }

    public function test_course_list_falls_back_to_instructional_language(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeCourse($teacher, [
            'language_code' => 'ar',
            'title_ar' => 'عربي فقط',
            'title_en' => null,
        ]);

        $this->getJson('/api/courses', ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.data.0.translation.is_fallback', true)
            ->assertJsonPath('data.data.0.translation.resolved_locale', 'ar')
            ->assertJsonPath('data.data.0.title', 'عربي فقط');
    }

    public function test_stored_translations_override_legacy_for_same_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'title_en' => 'Legacy English',
        ]);

        CourseTranslation::create([
            'course_id' => $course->id,
            'locale' => 'en',
            'title' => 'Table English',
            'description' => null,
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

    public function test_course_show_resolves_nested_taxonomy_for_content_locale(): void
    {
        $teacher = $this->makeUser('teacher');
        $tax = $this->taxonomy();
        $tax['stage']->update(['name_ar' => 'مرحلة عربية', 'name_en' => 'Stage EN']);
        $tax['subject']->update(['name_ar' => 'مادة عربية', 'name_en' => 'Subject EN']);
        $course = $this->makeCourse($teacher, ['status' => 'published', 'published_at' => now()]);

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
            'title_ar' => 'اختبار',
            'title_en' => 'Quiz EN',
        ]);
        $question = \App\Models\QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Q',
            'question_ar' => 'سؤال',
            'question_en' => 'Question EN',
            'type' => 'multiple_choice',
            'points' => 1,
            'order_index' => 1,
        ]);
        \App\Models\QuizOption::create([
            'question_id' => $question->id,
            'option_text' => 'A',
            'option_text_en' => 'Option EN',
            'order_index' => 1,
        ]);

        \Laravel\Sanctum\Sanctum::actingAs($teacher);

        $this->getJson("/api/quizzes/{$quiz->id}", ['X-Content-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.translation.resolved_locale', 'en')
            ->assertJsonPath('data.questions.0.translation.resolved_locale', 'en')
            ->assertJsonPath('data.questions.0.question', 'Question EN');
    }
}