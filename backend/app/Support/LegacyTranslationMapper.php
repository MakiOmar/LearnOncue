<?php

namespace App\Support;

use App\Models\Content;
use App\Models\ContentTopic;
use App\Models\ContentTopicTranslation;
use App\Models\Course;
use App\Models\CourseTranslation;
use App\Models\EducationalPath;
use App\Models\EducationalPathTranslation;
use App\Models\EducationalStage;
use App\Models\EducationalStageTranslation;
use App\Models\Lesson;
use App\Models\LessonTranslation;
use App\Models\Level;
use App\Models\LevelTranslation;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizOptionTranslation;
use App\Models\QuizQuestion;
use App\Models\QuizQuestionTranslation;
use App\Models\QuizTranslation;
use App\Models\School;
use App\Models\SchoolTranslation;
use App\Models\ContentTranslation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class LegacyTranslationMapper
{
    public static function course(Course $course): Collection
    {
        return self::mergeLocales([
            'ar' => [
                'title' => $course->title_ar ?: $course->title,
                'description' => $course->description_ar ?: $course->description,
            ],
            'en' => [
                'title' => $course->title_en,
                'description' => $course->description_en,
            ],
        ], CourseTranslation::class, ['title', 'description']);
    }

    public static function lesson(Lesson $lesson): Collection
    {
        return self::mergeLocales([
            'ar' => [
                'title' => $lesson->title_ar ?: $lesson->title,
                'description' => $lesson->description_ar ?: $lesson->description,
                'content' => $lesson->content,
            ],
            'en' => [
                'title' => $lesson->title_en,
                'description' => $lesson->description_en,
                'content' => null,
            ],
        ], LessonTranslation::class, ['title', 'description', 'content']);
    }

    public static function quiz(Quiz $quiz): Collection
    {
        return self::mergeLocales([
            'ar' => [
                'title' => $quiz->title_ar ?: $quiz->title,
                'description' => $quiz->description_ar ?: $quiz->description,
            ],
            'en' => [
                'title' => $quiz->title_en,
                'description' => $quiz->description_en,
            ],
        ], QuizTranslation::class, ['title', 'description']);
    }

    public static function quizQuestion(QuizQuestion $question): Collection
    {
        return self::mergeLocales([
            'ar' => [
                'question' => $question->question_ar ?: $question->question,
                'explanation' => $question->explanation_ar ?: $question->explanation,
            ],
            'en' => [
                'question' => $question->question_en,
                'explanation' => $question->explanation_en,
            ],
        ], QuizQuestionTranslation::class, ['question', 'explanation']);
    }

    public static function quizOption(QuizOption $option): Collection
    {
        return self::mergeLocales([
            'ar' => [
                'option_text' => $option->option_text_ar ?: $option->option_text,
                'explanation' => $option->explanation_ar ?: $option->explanation,
            ],
            'en' => [
                'option_text' => $option->option_text_en,
                'explanation' => $option->explanation_en,
            ],
        ], QuizOptionTranslation::class, ['option_text', 'explanation']);
    }

    public static function contentTopic(ContentTopic $topic): Collection
    {
        return self::mergeLocales([
            'ar' => ['name' => $topic->topic_name_ar],
            'en' => ['name' => $topic->topic_name_en],
        ], ContentTopicTranslation::class, ['name']);
    }

    public static function content(Content $content): Collection
    {
        return self::mergeLocales([
            'ar' => [
                'title' => $content->title_ar,
                'description' => $content->description_ar,
            ],
            'en' => [
                'title' => $content->title_en,
                'description' => $content->description_en,
            ],
        ], ContentTranslation::class, ['title', 'description']);
    }

    public static function educationalStage(EducationalStage $stage): Collection
    {
        return self::mergeLocales([
            'ar' => [
                'name' => $stage->name_ar ?: $stage->name,
                'description' => $stage->description_ar ?: $stage->description,
            ],
            'en' => [
                'name' => $stage->name_en,
                'description' => null,
            ],
        ], EducationalStageTranslation::class, ['name', 'description']);
    }

    public static function educationalPath(EducationalPath $path): Collection
    {
        return self::mergeLocales([
            'ar' => ['name' => $path->name_ar ?: $path->name],
            'en' => ['name' => $path->name_en],
        ], EducationalPathTranslation::class, ['name']);
    }

    public static function level(Level $level): Collection
    {
        return self::mergeLocales([
            'ar' => ['name' => $level->name_ar ?: $level->name],
            'en' => ['name' => $level->name_en],
        ], LevelTranslation::class, ['name']);
    }

    public static function school(School $school): Collection
    {
        return self::mergeLocales([
            'ar' => ['name' => $school->name_ar ?: $school->name],
            'en' => ['name' => $school->name_en],
        ], SchoolTranslation::class, ['name']);
    }

    /**
     * Bilingual taxonomy rows without a translation table (e.g. subjects, school types).
     *
     * @return Collection<int, Model>
     */
    public static function legacyReferenceName(Model $model): Collection
    {
        return self::mergeLocales([
            'ar' => ['name' => $model->getAttribute('name_ar') ?: $model->getAttribute('name')],
            'en' => ['name' => $model->getAttribute('name_en')],
        ], LevelTranslation::class, ['name']);
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @param  class-string<Model>  $translationClass
     * @param  list<string>  $fields
     * @return Collection<int, Model>
     */
    private static function mergeLocales(array $byLocale, string $translationClass, array $fields): Collection
    {
        $rows = collect();
        foreach ($byLocale as $locale => $values) {
            $payload = array_merge(['locale' => $locale], $values);
            $required = TranslationCompleteness::requiredFields(match ($translationClass) {
                CourseTranslation::class => TranslationCompleteness::ENTITY_COURSE,
                LessonTranslation::class => TranslationCompleteness::ENTITY_LESSON,
                QuizTranslation::class => TranslationCompleteness::ENTITY_QUIZ,
                QuizQuestionTranslation::class => TranslationCompleteness::ENTITY_QUIZ_QUESTION,
                QuizOptionTranslation::class => TranslationCompleteness::ENTITY_QUIZ_OPTION,
                ContentTranslation::class => TranslationCompleteness::ENTITY_CONTENT,
                ContentTopicTranslation::class => TranslationCompleteness::ENTITY_CONTENT_TOPIC,
                EducationalStageTranslation::class => TranslationCompleteness::ENTITY_EDUCATIONAL_STAGE,
                EducationalPathTranslation::class => TranslationCompleteness::ENTITY_EDUCATIONAL_PATH,
                LevelTranslation::class => TranslationCompleteness::ENTITY_LEVEL,
                SchoolTranslation::class => TranslationCompleteness::ENTITY_SCHOOL,
                default => TranslationCompleteness::ENTITY_COURSE,
            });
            $hasRequired = true;
            foreach ($required as $field) {
                if (! isset($payload[$field]) || trim((string) $payload[$field]) === '') {
                    $hasRequired = false;
                    break;
                }
            }
            if (! $hasRequired) {
                continue;
            }
            $rows->push(new $translationClass($payload));
        }

        return $rows;
    }

    /**
     * @param  Collection<int, Model>  $stored
     * @param  Collection<int, Model>  $legacy
     * @return Collection<int, Model>
     */
    public static function combineStoredAndLegacy(Collection $stored, Collection $legacy): Collection
    {
        if ($stored->isEmpty()) {
            return $legacy;
        }

        $byLocale = $legacy->keyBy(fn (Model $row) => strtolower((string) $row->getAttribute('locale')));
        foreach ($stored as $row) {
            $byLocale->put(strtolower((string) $row->getAttribute('locale')), $row);
        }

        return $byLocale->values();
    }
}