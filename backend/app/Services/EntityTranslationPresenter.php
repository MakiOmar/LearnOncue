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
use App\Support\ActiveSiteLocales;
use App\Support\ContentLocaleContext;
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

        return array_values(array_unique(array_merge(
            ActiveSiteLocales::codes(),
            $models
                ->pluck($localeAttribute)
                ->push($requested)
                ->map(fn ($code) => is_string($code) ? strtolower($code) : null)
                ->filter()
                ->all(),
        )));
    }

    /**
     * @return list<string>
     */
    public function localesToEagerLoadForReference(): array
    {
        return ActiveSiteLocales::codes();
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
        $rows = $course->relationLoaded('translations') ? $course->translations : collect();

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
        $rows = $lesson->relationLoaded('translations') ? $lesson->translations : collect();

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
        $rows = $quiz->relationLoaded('translations') ? $quiz->translations : collect();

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
        $rows = $question->relationLoaded('translations') ? $question->translations : collect();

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
        $rows = $option->relationLoaded('translations') ? $option->translations : collect();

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
        $rows = $content->relationLoaded('translations') ? $content->translations : collect();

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
        $rows = $stage->relationLoaded('translations') ? $stage->translations : collect();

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
        $rows = $path->relationLoaded('translations') ? $path->translations : collect();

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
        $rows = $level->relationLoaded('translations') ? $level->translations : collect();

        return $this->resolveReference(
            $rows,
            TranslationCompleteness::ENTITY_LEVEL,
            ['name'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function attachCourseTranslation(Course $course, bool $adminExactLocale, bool $forPublic = true): Course
    {
        $this->applyResolvedToModel($course, $this->presentCourse($course, $adminExactLocale, $forPublic), ['title', 'description'], $adminExactLocale);
        if ($forPublic) {
            $this->applyFeaturedImageAlt($course, 'title');
        }

        return $course;
    }

    public function applyFeaturedImageAlt(Model $model, string $titleAttribute): void
    {
        if (! array_key_exists('thumbnail', $model->getAttributes()) && ! $model->offsetExists('thumbnail')) {
            return;
        }

        $stored = trim((string) ($model->getAttributes()['thumbnail_alt'] ?? ''));
        $fallback = trim((string) ($model->getAttribute($titleAttribute) ?? ''));
        $model->setAttribute('thumbnail_alt', $stored !== '' ? $stored : $fallback);
    }

    public function attachLessonTranslation(Lesson $lesson, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): Lesson
    {
        $this->applyResolvedToModel($lesson, $this->presentLesson($lesson, $courseLanguageCode, $adminExactLocale, $forPublic), ['title', 'description', 'content'], $adminExactLocale);

        return $lesson;
    }

    public function attachQuizTranslation(Quiz $quiz, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): Quiz
    {
        $this->applyResolvedToModel($quiz, $this->presentQuiz($quiz, $courseLanguageCode, $adminExactLocale, $forPublic), ['title', 'description'], $adminExactLocale);

        return $quiz;
    }

    public function attachQuizQuestionTranslation(QuizQuestion $question, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): QuizQuestion
    {
        $this->applyResolvedToModel($question, $this->presentQuizQuestion($question, $courseLanguageCode, $adminExactLocale, $forPublic), ['question', 'explanation'], $adminExactLocale);

        return $question;
    }

    public function attachQuizOptionTranslation(QuizOption $option, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): QuizOption
    {
        $this->applyResolvedToModel($option, $this->presentQuizOption($option, $courseLanguageCode, $adminExactLocale, $forPublic), ['option_text', 'explanation'], $adminExactLocale);

        return $option;
    }

    public function attachContentTranslation(Content $content, bool $adminExactLocale, bool $forPublic = true): Content
    {
        $resolved = $this->presentContent($content, $adminExactLocale, $forPublic);
        $this->applyResolvedToModel($content, $resolved, ['title', 'description'], $adminExactLocale);

        return $content;
    }

    public function attachEducationalStage(EducationalStage $stage, bool $adminExactLocale, bool $forPublic = true): EducationalStage
    {
        $this->applyResolvedToModel($stage, $this->presentEducationalStage($stage, $adminExactLocale, $forPublic), ['name', 'description'], $adminExactLocale);

        return $stage;
    }

    public function attachEducationalPath(EducationalPath $path, bool $adminExactLocale, bool $forPublic = true): EducationalPath
    {
        $this->applyResolvedToModel($path, $this->presentEducationalPath($path, $adminExactLocale, $forPublic), ['name'], $adminExactLocale);

        return $path;
    }

    public function attachLevel(Level $level, bool $adminExactLocale, bool $forPublic = true): Level
    {
        $this->applyResolvedToModel($level, $this->presentLevel($level, $adminExactLocale, $forPublic), ['name'], $adminExactLocale);

        return $level;
    }

    public function attachNamed(Model $model, string $entityType, array $fields, bool $adminExactLocale, bool $forPublic = true): Model
    {
        $rows = $model->relationLoaded('translations') ? $model->translations : collect();
        $resolved = $this->resolveReference($rows, $entityType, $fields, $adminExactLocale, $forPublic);
        $this->applyResolvedToModel($model, $resolved, $fields, $adminExactLocale);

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
            null,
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
            null,
            $attributes,
            $forPublic,
            $adminExactLocale,
        );
    }

    /**
     * @param  list<string>  $overlayFields
     */
    private function applyResolvedToModel(Model $model, ResolvedTranslation $resolved, array $overlayFields, bool $includeTranslations = false): void
    {
        $payload = $resolved->toArray();
        unset($payload['fields']);
        $translation = array_merge($payload, $resolved->fields);
        $model->setAttribute('translation', $translation);

        if ($includeTranslations && $model->relationLoaded('translations')) {
            $map = [];
            foreach ($model->translations as $row) {
                $locale = strtolower((string) $row->getAttribute('locale'));
                $fields = [];
                foreach ($overlayFields as $field) {
                    $fields[$field] = $row->getAttribute($field);
                }
                $map[$locale] = $fields;
            }
            $model->unsetRelation('translations');
            $model->setAttribute('translations', $map);
        } else {
            $model->unsetRelation('translations');
        }

        if ($resolved->isMissing) {
            foreach ($overlayFields as $field) {
                $model->setAttribute($field, null);
            }

            return;
        }

        foreach ($overlayFields as $field) {
            if (array_key_exists($field, $resolved->fields)) {
                $model->setAttribute($field, $resolved->fields[$field]);
            }
        }
    }
}