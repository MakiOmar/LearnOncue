<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Quiz;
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

        $instructional = $courseLanguageCode ?? $quiz->course?->language_code;

        return $this->resolveLearning(
            $rows,
            TranslationCompleteness::ENTITY_QUIZ,
            $instructional,
            ['title', 'description'],
            $adminExactLocale,
            $forPublic,
        );
    }

    public function attachCourseTranslation(Course $course, bool $adminExactLocale, bool $forPublic = true): Course
    {
        $resolved = $this->presentCourse($course, $adminExactLocale, $forPublic);
        $this->applyResolvedToModel($course, $resolved, ['title', 'description']);

        return $course;
    }

    public function attachLessonTranslation(Lesson $lesson, ?string $courseLanguageCode, bool $adminExactLocale, bool $forPublic = true): Lesson
    {
        $resolved = $this->presentLesson($lesson, $courseLanguageCode, $adminExactLocale, $forPublic);
        $this->applyResolvedToModel($lesson, $resolved, ['title', 'description', 'content']);

        return $lesson;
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