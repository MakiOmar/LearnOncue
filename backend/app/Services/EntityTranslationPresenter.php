<?php

namespace App\Services;

use App\Models\Content;
use App\Models\ContentTopic;
use App\Models\Course;
use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\School;
use App\Support\ActiveSiteLocales;
use App\Support\ContentLocaleContext;
use App\Support\LegacyTranslationMapper;
use App\Support\ResolvedTranslation;
use App\Support\TranslationCompleteness;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class EntityTranslationPresenter
{
    public function __construct(
        private readonly TranslationResolver $resolver,
    ) {}

    /**
     * @return list<string>
     */
    public function localesToEagerLoadForLearning(Collection $models, string $localeAttribute = 'language_code'): array
    {
        $requested = ContentLocaleContext::fromContainer()->resolved;

        return $models
            ->pluck($localeAttribute)
            ->push($requested)
            ->map(fn ($code) => is_string($code) ? strtolower($code) : null)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    public function localesToEagerLoadForReference(): array
    {
        $requested = ContentLocaleContext::fromContainer()->resolved;
        $default = ActiveSiteLocales::deploymentDefault();

        return array_values(array_unique([$requested, $default]));
    }

    /**
     * @return list<string>
     */
    public function localesForLearning(?string $courseLanguageCode): array
    {
        return array_values(array_unique(array_filter([
            ContentLocaleContext::fromContainer()->resolved,
            $courseLanguageCode ? strtolower($courseLanguageCode) : null,
        ])));
    }

    public function presentCourse(Course $course, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $course->relationLoaded('translations') ? $course->translations : collect(),
            LegacyTranslationMapper::course($course),
        );

        return $this->resolveLearning(
            $rows,
            TranslationCompleteness::ENTITY_COURSE,
            $course->language_code,
            ['title', 'description'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentLesson(Lesson $lesson, ?string $courseLanguageCode, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $lesson->relationLoaded('translations') ? $lesson->translations : collect(),
            LegacyTranslationMapper::lesson($lesson),
        );

        return $this->resolveLearning(
            $rows,
            TranslationCompleteness::ENTITY_LESSON,
            $courseLanguageCode ?? $lesson->course?->language_code,
            ['title', 'description', 'content'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentQuiz(Quiz $quiz, ?string $courseLanguageCode, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $quiz->relationLoaded('translations') ? $quiz->translations : collect(),
            LegacyTranslationMapper::quiz($quiz),
        );

        return $this->resolveLearning(
            $rows,
            TranslationCompleteness::ENTITY_QUIZ,
            $courseLanguageCode ?? $quiz->course?->language_code,
            ['title', 'description'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentQuizQuestion(QuizQuestion $question, ?string $courseLanguageCode, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $question->relationLoaded('translations') ? $question->translations : collect(),
            LegacyTranslationMapper::quizQuestion($question),
        );

        return $this->resolveLearning(
            $rows,
            TranslationCompleteness::ENTITY_QUIZ_QUESTION,
            $courseLanguageCode ?? $question->quiz?->course?->language_code,
            ['question', 'explanation'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentQuizOption(QuizOption $option, ?string $courseLanguageCode, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $option->relationLoaded('translations') ? $option->translations : collect(),
            LegacyTranslationMapper::quizOption($option),
        );

        return $this->resolveLearning(
            $rows,
            TranslationCompleteness::ENTITY_QUIZ_OPTION,
            $courseLanguageCode,
            ['option_text', 'explanation'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentContent(Content $content, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $content->relationLoaded('translations') ? $content->translations : collect(),
            LegacyTranslationMapper::content($content),
        );

        return $this->resolveReference(
            $rows,
            TranslationCompleteness::ENTITY_CONTENT,
            ['title', 'description'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentEducationalStage(EducationalStage $stage, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $stage->relationLoaded('translations') ? $stage->translations : collect(),
            LegacyTranslationMapper::educationalStage($stage),
        );

        return $this->resolveReference(
            $rows,
            TranslationCompleteness::ENTITY_EDUCATIONAL_STAGE,
            ['name', 'description'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentEducationalPath(EducationalPath $path, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $path->relationLoaded('translations') ? $path->translations : collect(),
            LegacyTranslationMapper::educationalPath($path),
        );

        return $this->resolveReference(
            $rows,
            TranslationCompleteness::ENTITY_EDUCATIONAL_PATH,
            ['name'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentLevel(Level $level, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $level->relationLoaded('translations') ? $level->translations : collect(),
            LegacyTranslationMapper::level($level),
        );

        return $this->resolveReference(
            $rows,
            TranslationCompleteness::ENTITY_LEVEL,
            ['name'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function presentSchool(School $school, bool $adminExactLocale = false, bool $forPublic = true): ResolvedTranslation
    {
        $rows = LegacyTranslationMapper::combineStoredAndLegacy(
            $school->relationLoaded('translations') ? $school->translations : collect(),
            LegacyTranslationMapper::school($school),
        );

        return $this->resolveReference(
            $rows,
            TranslationCompleteness::ENTITY_SCHOOL,
            ['name'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function attachCourseTranslation(Course $course, bool $adminExactLocale, bool $forPublic = true): Course
    {
        $this->applyResolvedToModel($course, $this->presentCourse($course, $adminExactLocale, $forPublic), ['title', 'description']);

        return $course;
    }

    public function attachLessonTranslation(Lesson $lesson, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): Lesson
    {
        $this->applyResolvedToModel($lesson, $this->presentLesson($lesson, $courseLanguageCode, $adminExactLocale, $forPublic), ['title', 'description', 'content']);

        return $lesson;
    }

    public function attachQuizTranslation(Quiz $quiz, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): Quiz
    {
        $this->applyResolvedToModel($quiz, $this->presentQuiz($quiz, $courseLanguageCode, $adminExactLocale, $forPublic), ['title', 'description']);

        return $quiz;
    }

    public function attachQuizQuestionTranslation(QuizQuestion $question, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): QuizQuestion
    {
        $this->applyResolvedToModel($question, $this->presentQuizQuestion($question, $courseLanguageCode, $adminExactLocale, $forPublic), ['question', 'explanation']);

        return $question;
    }

    public function attachQuizOptionTranslation(QuizOption $option, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): QuizOption
    {
        $this->applyResolvedToModel($option, $this->presentQuizOption($option, $courseLanguageCode, $adminExactLocale, $forPublic), ['option_text', 'explanation']);

        return $option;
    }

    public function attachContentTranslation(Content $content, bool $adminExactLocale, bool $forPublic = true): Content
    {
        $resolved = $this->presentContent($content, $adminExactLocale, $forPublic);
        $this->applyResolvedToModel($content, $resolved, []);

        return $content;
    }

    public function attachEducationalStage(EducationalStage $stage, bool $adminExactLocale, bool $forPublic = true): EducationalStage
    {
        $this->applyResolvedToModel($stage, $this->presentEducationalStage($stage, $adminExactLocale, $forPublic), ['name', 'description']);

        return $stage;
    }

    public function attachEducationalPath(EducationalPath $path, bool $adminExactLocale, bool $forPublic = true): EducationalPath
    {
        $this->applyResolvedToModel($path, $this->presentEducationalPath($path, $adminExactLocale, $forPublic), ['name']);

        return $path;
    }

    public function attachLevel(Level $level, bool $adminExactLocale, bool $forPublic = true): Level
    {
        $this->applyResolvedToModel($level, $this->presentLevel($level, $adminExactLocale, $forPublic), ['name']);

        return $level;
    }

    public function attachLegacyReferenceName(Model $model, bool $adminExactLocale, bool $forPublic = true): Model
    {
        $rows = LegacyTranslationMapper::legacyReferenceName($model);
        $resolved = $this->resolveReference(
            $rows,
            TranslationCompleteness::ENTITY_LEVEL,
            ['name'],
            $adminExactLocale,
            $forPublic,
        );
        $this->applyResolvedToModel($model, $resolved, ['name']);

        return $model;
    }

    public function attachQuizWithNested(
        Quiz $quiz,
        ?string $courseLanguageCode,
        bool $adminExactLocale,
        bool $forPublic = true,
    ): Quiz {
        $locales = $this->localesForLearning($courseLanguageCode);
        if ($locales !== []) {
            $quiz->loadMissing(['translations' => fn ($query) => $query->whereIn('locale', $locales)]);
            if ($quiz->relationLoaded('questions')) {
                $quiz->questions->load([
                    'translations' => fn ($query) => $query->whereIn('locale', $locales),
                    'options.translations' => fn ($query) => $query->whereIn('locale', $locales),
                ]);
            }
        }

        $this->attachQuizTranslation($quiz, $courseLanguageCode, $adminExactLocale, $forPublic);

        if ($quiz->relationLoaded('questions')) {
            $quiz->setRelation('questions', $quiz->questions->map(function (QuizQuestion $question) use ($courseLanguageCode, $adminExactLocale, $forPublic) {
                $this->attachQuizQuestionTranslation($question, $courseLanguageCode, $adminExactLocale, $forPublic);
                if ($question->relationLoaded('options')) {
                    $question->setRelation('options', $question->options->map(
                        fn (QuizOption $option) => $this->attachQuizOptionTranslation($option, $courseLanguageCode, $adminExactLocale, $forPublic)
                    ));
                }

                return $question;
            }));
        }

        return $quiz;
    }

    /**
     * @param  Collection<int, Model>  $rows
     * @param  list<string>  $attributes
     */
    private function resolveLearning(
        Collection $rows,
        string $entityType,
        ?string $instructionalLocale,
        array $attributes,
        bool $adminExactLocale,
        bool $forPublic,
    ): ResolvedTranslation {
        $requested = ContentLocaleContext::fromContainer()->resolved;

        return $this->resolver->resolve(
            $rows,
            $entityType,
            $requested,
            $this->resolver->learningFallbackLocale($instructionalLocale),
            $attributes,
            $forPublic,
            $adminExactLocale,
        );
    }

    /**
     * @param  Collection<int, Model>  $rows
     * @param  list<string>  $attributes
     */
    private function resolveReference(
        Collection $rows,
        string $entityType,
        array $attributes,
        bool $adminExactLocale,
        bool $forPublic,
    ): ResolvedTranslation {
        $requested = ContentLocaleContext::fromContainer()->resolved;

        return $this->resolver->resolve(
            $rows,
            $entityType,
            $requested,
            $this->resolver->referenceFallbackLocale(),
            $attributes,
            $forPublic,
            $adminExactLocale,
        );
    }

    /**
     * @param  list<string>  $overlayFields
     */
    private function applyResolvedToModel(Model $model, ResolvedTranslation $resolved, array $overlayFields): void
    {
        $payload = $resolved->toArray();
        unset($payload['fields']);
        $translation = array_merge($payload, $resolved->fields);
        $model->setAttribute('translation', $translation);

        if ($resolved->isMissing) {
            return;
        }

        foreach ($overlayFields as $field) {
            if (array_key_exists($field, $resolved->fields)) {
                $model->setAttribute($field, $resolved->fields[$field]);
            }
        }
    }
}