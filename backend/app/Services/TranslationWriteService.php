<?php

namespace App\Services;

use App\Models\Content;
use App\Models\ContentTopic;
use App\Models\ContentTopicTranslation;
use App\Models\ContentTranslation;
use App\Models\Course;
use App\Models\CourseTranslation;
use App\Models\Currency;
use App\Models\CurrencyTranslation;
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
use App\Models\SchoolType;
use App\Models\SchoolTypeTranslation;
use App\Models\Semester;
use App\Models\SemesterTranslation;
use App\Models\SiteSettingTranslation;
use App\Models\Subject;
use App\Models\SubjectTranslation;
use App\Support\ActiveSiteLocales;
use App\Support\HtmlSanitizer;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class TranslationWriteService
{
    /**
     * @param  list<string>  $fields
     * @param  list<string>  $requiredFields
     * @return array<string, mixed>
     */
    public function nestedTranslationRules(array $fields, int $stringMax = 5000, bool $requireDefault = false, array $requiredFields = []): array
    {
        $rules = [
            'translations' => [$requireDefault ? 'required' : 'sometimes', 'array', $this->activeLocaleKeysRule()],
        ];

        $default = ActiveSiteLocales::deploymentDefault();
        foreach (ActiveSiteLocales::codes() as $locale) {
            $rules["translations.{$locale}"] = 'nullable|array';
            foreach ($fields as $field) {
                $required = $requireDefault && $locale === $default && in_array($field, $requiredFields, true);
                $rules["translations.{$locale}.{$field}"] = ($required ? 'required' : 'nullable').'|string|max:'.$stringMax;
            }
        }

        return $rules;
    }

    /**
     * @return array<string, list<string>>
     */
    public function prohibitedLegacyRules(array $fields): array
    {
        $rules = [];
        foreach ($fields as $field) {
            $rules[$field] = ['prohibited'];
        }

        return $rules;
    }

    private function activeLocaleKeysRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_array($value)) {
                return;
            }

            foreach (array_keys($value) as $locale) {
                if (! ActiveSiteLocales::isActive(strtolower((string) $locale))) {
                    $fail("Locale \"{$locale}\" is not active.");
                }
            }
        };
    }

    /**
     * @param  array<string, mixed>|null  $nested
     */
    public function assertActiveLocales(?array $nested): void
    {
        if ($nested === null) {
            return;
        }

        $this->assertActiveLocalesInMerged($nested);
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     */
    private function assertActiveLocalesInMerged(array $byLocale): void
    {
        foreach (array_keys($byLocale) as $locale) {
            if (! ActiveSiteLocales::isActive(strtolower((string) $locale))) {
                throw ValidationException::withMessages([
                    'translations' => ["Locale \"{$locale}\" is not active."],
                ]);
            }
        }
    }

    public function syncCourse(Course $course, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, CourseTranslation::class, 'course_id', $course->id, ['description']);
        $this->mirror($course, $byLocale, ['title', 'description']);
    }

    public function syncLesson(Lesson $lesson, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, LessonTranslation::class, 'lesson_id', $lesson->id, ['description', 'content']);
        $this->mirror($lesson, $byLocale, ['title', 'description', 'content']);
    }

    public function syncQuiz(Quiz $quiz, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, QuizTranslation::class, 'quiz_id', $quiz->id, ['description']);
        $this->mirror($quiz, $byLocale, ['title', 'description']);
    }

    public function syncQuizQuestion(QuizQuestion $question, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, QuizQuestionTranslation::class, 'quiz_question_id', $question->id, ['question', 'explanation']);
        $this->mirror($question, $byLocale, ['question', 'explanation']);
    }

    public function syncQuizOption(QuizOption $option, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, QuizOptionTranslation::class, 'quiz_option_id', $option->id, ['option_text', 'explanation']);
        $this->mirror($option, $byLocale, ['option_text', 'explanation']);
    }

    public function syncContent(Content $content, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, ContentTranslation::class, 'content_id', $content->id, ['description']);
    }

    public function syncContentTopic(ContentTopic $topic, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, ContentTopicTranslation::class, 'content_topic_id', $topic->id, []);
    }

    public function syncEducationalStage(EducationalStage $stage, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, EducationalStageTranslation::class, 'educational_stage_id', $stage->id, ['description']);
        $this->mirror($stage, $byLocale, ['name', 'description']);
    }

    public function syncEducationalPath(EducationalPath $path, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, EducationalPathTranslation::class, 'educational_path_id', $path->id, []);
        $this->mirror($path, $byLocale, ['name']);
    }

    public function syncLevel(Level $level, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, LevelTranslation::class, 'level_id', $level->id, []);
        $this->mirror($level, $byLocale, ['name']);
    }

    public function syncSubject(Subject $subject, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, SubjectTranslation::class, 'subject_id', $subject->id, ['description']);
        $this->mirror($subject, $byLocale, ['name', 'description']);
    }

    public function syncSchoolType(SchoolType $schoolType, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, SchoolTypeTranslation::class, 'school_type_id', $schoolType->id, ['description']);
        $this->mirror($schoolType, $byLocale, ['name']);
    }

    public function syncSemester(Semester $semester, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, SemesterTranslation::class, 'semester_id', $semester->id, []);
        $this->mirror($semester, $byLocale, ['name']);
    }

    public function syncCurrency(Currency $currency, ?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        $this->write($byLocale, CurrencyTranslation::class, 'currency_id', $currency->id, []);
        $this->mirror($currency, $byLocale, ['name', 'symbol']);
    }

    /**
     * @param  array<string, mixed>|null  $nested
     */
    public function syncSettings(?array $nested): void
    {
        $byLocale = $this->normalize($nested);
        foreach ($byLocale as $locale => $fields) {
            if ($fields === []) {
                continue;
            }
            SiteSettingTranslation::updateOrCreate(
                ['locale' => $locale],
                $fields,
            );
        }
    }

    /**
     * @param  array<string, mixed>|null  $nested
     * @return array<string, array<string, mixed>>
     */
    private function normalize(?array $nested): array
    {
        if ($nested === null) {
            return [];
        }

        $this->assertActiveLocalesInMerged($nested);
        $out = [];
        foreach ($nested as $locale => $fields) {
            if (! is_array($fields)) {
                continue;
            }
            $clean = [];
            foreach ($fields as $key => $value) {
                if ($value === null) {
                    continue;
                }
                $clean[$key] = is_string($value) ? $value : (string) $value;
            }
            if ($clean !== []) {
                $out[strtolower((string) $locale)] = $clean;
            }
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @param  class-string<Model>  $translationClass
     * @param  list<string>  $htmlFields
     */
    private function write(array $byLocale, string $translationClass, string $foreignKey, int $id, array $htmlFields): void
    {
        foreach ($byLocale as $locale => $fields) {
            $translationClass::updateOrCreate(
                [$foreignKey => $id, 'locale' => $locale],
                HtmlSanitizer::sanitizeKeys($fields, $htmlFields),
            );
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $byLocale
     * @param  list<string>  $fields
     */
    private function mirror(Model $model, array $byLocale, array $fields): void
    {
        $default = ActiveSiteLocales::deploymentDefault();
        $source = $byLocale[$default] ?? null;
        if ($source === null) {
            $model->loadMissing(['translations' => fn ($query) => $query->where('locale', $default)]);
            $row = $model->translations->first();
            if (! $row) {
                return;
            }
            $source = $row->only($fields);
        }

        $update = [];
        foreach ($fields as $field) {
            if (array_key_exists($field, $source) && $source[$field] !== null && $source[$field] !== '') {
                $update[$field] = $source[$field];
            }
        }
        if ($update !== []) {
            $model->update($update);
        }
    }
}
