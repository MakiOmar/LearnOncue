<?php

namespace Tests\Unit;

use App\Models\Course;
use App\Models\CourseTranslation;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizOptionTranslation;
use App\Models\QuizQuestion;
use App\Models\QuizQuestionTranslation;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TranslationModelTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_course_translation_belongs_to_course_and_locale_is_unique(): void
    {
        $course = $this->makeCourse($this->makeUser('teacher'));

        $translation = CourseTranslation::where('course_id', $course->id)->where('locale', 'ar')->firstOrFail();
        $translation->update(['title' => 'عنوان']);

        $this->assertTrue($course->fresh()->translations->contains($translation));
        $this->assertSame($course->id, $translation->course->id);

        $this->expectException(QueryException::class);
        CourseTranslation::create([
            'course_id' => $course->id,
            'locale' => 'ar',
            'title' => 'مكرر',
        ]);
    }

    public function test_deleting_course_cascades_translations(): void
    {
        $course = $this->makeCourse($this->makeUser('teacher'));
        CourseTranslation::where('course_id', $course->id)->where('locale', 'en')->update(['title' => 'Title']);

        $course->delete();

        $this->assertDatabaseMissing('course_translations', ['course_id' => $course->id]);
    }

    public function test_deleting_one_translation_leaves_siblings_and_parent(): void
    {
        $course = $this->makeCourse($this->makeUser('teacher'));
        $ar = CourseTranslation::where('course_id', $course->id)->where('locale', 'ar')->firstOrFail();
        $en = CourseTranslation::where('course_id', $course->id)->where('locale', 'en')->firstOrFail();
        $ar->update(['title' => 'ع']);
        $en->update(['title' => 'E']);

        $ar->delete();

        $this->assertModelExists($course);
        $this->assertModelExists($en);
        $this->assertDatabaseMissing('course_translations', ['id' => $ar->id]);
    }

    public function test_invalid_locale_rejected_by_foreign_key(): void
    {
        $course = $this->makeCourse($this->makeUser('teacher'));

        $this->expectException(QueryException::class);
        CourseTranslation::create([
            'course_id' => $course->id,
            'locale' => 'zz',
            'title' => 'Bad locale',
        ]);
    }

    public function test_quiz_question_and_option_translations_exist(): void
    {
        $course = $this->makeCourse($this->makeUser('teacher'));
        $quiz = Quiz::create([
            'title' => 'Q',
            'course_id' => $course->id,
            'type' => 'practice',
            'status' => 'draft',
        ]);
        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'question' => 'Stem',
            'type' => 'multiple_choice',
            'points' => 1,
            'order_index' => 1,
        ]);
        $option = QuizOption::create([
            'question_id' => $question->id,
            'option_text' => 'A',
            'order_index' => 1,
        ]);

        QuizQuestionTranslation::create([
            'quiz_question_id' => $question->id,
            'locale' => 'ar',
            'question' => 'سؤال',
        ]);
        QuizOptionTranslation::create([
            'quiz_option_id' => $option->id,
            'locale' => 'ar',
            'option_text' => 'خيار',
        ]);

        $this->assertCount(1, $question->fresh()->translations);
        $this->assertCount(1, $option->fresh()->translations);
    }
}