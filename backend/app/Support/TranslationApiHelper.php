<?php

namespace App\Support;

use App\Models\Content;
use App\Models\ContentTopic;
use App\Models\Course;
use App\Services\CourseCurrencyResolver;
use App\Models\Currency;
use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\SchoolType;
use App\Models\Semester;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Model;
use App\Services\EntityTranslationPresenter;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class TranslationApiHelper
{
    public static function canManageCourse(Request $request, Course $course): bool
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! $user) {
            return false;
        }

        if (RoleHelper::isAdmin($user)) {
            return true;
        }

        return RoleHelper::isTeacher($user) && (int) $course->instructor_id === (int) $user->id;
    }

    public static function adminExactReference(Request $request): bool
    {
        return RoleHelper::isAdmin($request->user('sanctum') ?? $request->user());
    }

    public static function adminExactContent(Request $request, Content $content): bool
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! $user) {
            return false;
        }
        if (RoleHelper::isAdmin($user)) {
            return true;
        }

        return RoleHelper::isTeacher($user) && (int) $content->teacher_id === (int) $user->id;
    }

    public static function eagerLoadCourseTranslations(LengthAwarePaginator|Collection $courses): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $collection = $courses instanceof LengthAwarePaginator ? $courses->getCollection() : $courses;
        $locales = $presenter->localesToEagerLoadForLearning($collection);

        if ($collection->isEmpty() || $locales === []) {
            return;
        }

        $collection->load([
            'translations' => fn ($query) => $query->whereIn('locale', $locales),
        ]);
    }

    public static function presentCourses(Collection $courses, Request $request, bool $forPublic): Collection
    {
        $presenter = app(EntityTranslationPresenter::class);

        return $courses->map(function (Course $course) use ($request, $forPublic, $presenter) {
            return $presenter->attachCourseTranslation($course, self::canManageCourse($request, $course), $forPublic);
        });
    }

  /**
   * @param  LengthAwarePaginator<Lesson>|Collection<int, Lesson>  $lessons
   */
    public static function presentLessons(LengthAwarePaginator|Collection $lessons, Request $request, bool $forPublic): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $collection = $lessons instanceof LengthAwarePaginator ? $lessons->getCollection() : $lessons;
        $collection->load(['course:id,language_code,instructor_id']);
        $locales = $presenter->localesToEagerLoadForLearning($collection->pluck('course')->filter());
        if ($locales !== []) {
            $collection->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }

        $collection->transform(function (Lesson $lesson) use ($request, $forPublic, $presenter) {
            $adminExact = $lesson->course && self::canManageCourse($request, $lesson->course);

            return $presenter->attachLessonTranslation(
                $lesson,
                $lesson->course?->language_code,
                (bool) $adminExact,
                $forPublic,
            );
        });
    }

    public static function presentLessonModel(Lesson $lesson, Request $request, bool $forPublic): Lesson
    {
        $lesson->loadMissing(['course:id,language_code,instructor_id']);
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesForLearning($lesson->course?->language_code);
        if ($locales !== []) {
            $lesson->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }
        $adminExact = $lesson->course && self::canManageCourse($request, $lesson->course);

        return $presenter->attachLessonTranslation($lesson, $lesson->course?->language_code, (bool) $adminExact, $forPublic);
    }

  /**
   * @param  LengthAwarePaginator<Quiz>|Collection<int, Quiz>  $quizzes
   */
    public static function presentQuizzes(LengthAwarePaginator|Collection $quizzes, Request $request, bool $forPublic): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $collection = $quizzes instanceof LengthAwarePaginator ? $quizzes->getCollection() : $quizzes;
        $collection->load(['course:id,language_code,instructor_id']);
        $locales = $presenter->localesToEagerLoadForLearning($collection->pluck('course')->filter());
        if ($locales !== []) {
            $collection->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }

        $collection->transform(function (Quiz $quiz) use ($request, $forPublic, $presenter) {
            $adminExact = $quiz->course && self::canManageCourse($request, $quiz->course);

            return $presenter->attachQuizTranslation(
                $quiz,
                $quiz->course?->language_code,
                (bool) $adminExact,
                $forPublic,
            );
        });
    }

    public static function presentQuizModel(Quiz $quiz, Request $request, bool $isManager, bool $forPublic): Quiz
    {
        $quiz->loadMissing(['course:id,language_code,instructor_id']);
        $presenter = app(EntityTranslationPresenter::class);

        return $presenter->attachQuizWithNested(
            $quiz,
            $quiz->course?->language_code,
            $isManager,
            $forPublic,
        );
    }

  /**
   * @param  Collection<int, QuizQuestion>  $questions
   */
    public static function presentQuizQuestions(Collection $questions, ?string $courseLanguageCode, bool $adminExact, bool $forPublic): Collection
    {
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesForLearning($courseLanguageCode);
        if ($locales !== []) {
            $questions->load([
                'translations' => fn ($q) => $q->whereIn('locale', $locales),
                'options.translations' => fn ($q) => $q->whereIn('locale', $locales),
            ]);
        }

        return $questions->map(function ($question) use ($presenter, $courseLanguageCode, $adminExact, $forPublic) {
            $presenter->attachQuizQuestionTranslation($question, $courseLanguageCode, $adminExact, $forPublic);
            if ($question->relationLoaded('options')) {
                $question->setRelation('options', $question->options->map(
                    fn ($option) => $presenter->attachQuizOptionTranslation($option, $courseLanguageCode, $adminExact, $forPublic)
                ));
            }

            return $question;
        });
    }

  /**
   * @param  LengthAwarePaginator<Content>|Collection<int, Content>  $items
   */
    public static function presentContent(LengthAwarePaginator|Collection $items, Request $request, bool $forPublic): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $collection = $items instanceof LengthAwarePaginator ? $items->getCollection() : $items;
        $locales = $presenter->localesToEagerLoadForReference();
        foreach ($collection as $content) {
            if ($locales !== []) {
                $content->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
            }
        }

        $collection->transform(function (Content $content) use ($request, $forPublic, $presenter) {
            return $presenter->attachContentTranslation($content, self::adminExactContent($request, $content), $forPublic);
        });
    }

  /**
   * @param  Collection<int, EducationalStage>  $stages
   */
    public static function presentEducationalStages(Collection $stages, Request $request, bool $forPublic = true): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesToEagerLoadForReference();
        foreach ($stages as $stage) {
            if ($locales !== []) {
                $stage->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
            }
        }
        $adminExact = self::adminExactReference($request);
        $stages->transform(fn (EducationalStage $stage) => $presenter->attachEducationalStage($stage, $adminExact, $forPublic));
    }

  /**
   * @param  Collection<int, EducationalPath>  $paths
   */
    public static function presentEducationalPaths(Collection $paths, Request $request, bool $forPublic = true): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesToEagerLoadForReference();
        foreach ($paths as $path) {
            if ($locales !== []) {
                $path->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
            }
        }
        $adminExact = self::adminExactReference($request);
        $paths->transform(fn (EducationalPath $path) => $presenter->attachEducationalPath($path, $adminExact, $forPublic));
    }

  /**
   * @param  Collection<int, Level>  $levels
   */
    public static function presentLevels(Collection $levels, Request $request, bool $forPublic = true): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesToEagerLoadForReference();
        foreach ($levels as $level) {
            if ($locales !== []) {
                $level->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
            }
        }
        $adminExact = self::adminExactReference($request);
        $levels->transform(fn (Level $level) => $presenter->attachLevel($level, $adminExact, $forPublic));
    }

    /**
     * @param  Collection<int, \App\Models\Subject>  $subjects
     */
    public static function presentSubjects(Collection $subjects, Request $request, bool $forPublic = true): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesToEagerLoadForReference();
        $eloquent = \Illuminate\Database\Eloquent\Collection::make($subjects->all());
        if ($locales !== [] && $eloquent->isNotEmpty()) {
            $eloquent->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }
        $adminExact = self::adminExactReference($request);
        $eloquent->each(function (Subject $row) use ($presenter, $adminExact, $forPublic): void {
            $presenter->attachNamed($row, \App\Support\TranslationCompleteness::ENTITY_SUBJECT, ['name', 'description'], $adminExact, $forPublic);
            if ($forPublic) {
                $presenter->applyFeaturedImageAlt($row, 'name');
            }
        });
        $subjects->splice(0, $subjects->count(), $eloquent->all());
    }

    /**
     * @param  Collection<int, \App\Models\SchoolType>  $schoolTypes
     */
    public static function presentSchoolTypes(Collection $schoolTypes, Request $request, bool $forPublic = true): void
    {
        self::presentNamed($schoolTypes, $request, \App\Support\TranslationCompleteness::ENTITY_SCHOOL_TYPE, ['name', 'description'], $forPublic);
    }

    /**
     * @param  Collection<int, \App\Models\Semester>  $semesters
     */
    public static function presentSemesters(Collection $semesters, Request $request, bool $forPublic = true): void
    {
        self::presentNamed($semesters, $request, \App\Support\TranslationCompleteness::ENTITY_SEMESTER, ['name'], $forPublic);
    }

    /**
     * @param  Collection<int, \App\Models\Currency>  $currencies
     */
    public static function presentCurrencies(Collection $currencies, Request $request, bool $forPublic = true): void
    {
        self::presentNamed($currencies, $request, \App\Support\TranslationCompleteness::ENTITY_CURRENCY, ['name', 'symbol'], $forPublic);
    }

    /**
     * @param  Collection<int, Model>  $rows
     * @param  list<string>  $fields
     */
    private static function presentNamed(Collection $rows, Request $request, string $entityType, array $fields, bool $forPublic): void
    {
        $presenter = app(EntityTranslationPresenter::class);
        $locales = $presenter->localesToEagerLoadForReference();
        $eloquent = \Illuminate\Database\Eloquent\Collection::make($rows->all());
        if ($locales !== [] && $eloquent->isNotEmpty()) {
            $eloquent->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }
        $adminExact = self::adminExactReference($request);
        $eloquent->each(fn (Model $row) => $presenter->attachNamed($row, $entityType, $fields, $adminExact, $forPublic));
        $rows->splice(0, $rows->count(), $eloquent->all());
    }

    public static function presentCourseNestedRelations(
        Course $course,
        Request $request,
        bool $adminExact,
        bool $forPublic,
    ): void {
        $presenter = app(EntityTranslationPresenter::class);
        $refLocales = $presenter->localesToEagerLoadForReference();

        if ($course->relationLoaded('educationalStage') && $course->educationalStage) {
            $stage = $course->educationalStage;
            if ($refLocales !== []) {
                $stage->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $presenter->attachEducationalStage($stage, $adminExact, $forPublic);
        }

        if ($course->relationLoaded('level') && $course->level) {
            $level = $course->level;
            if ($refLocales !== []) {
                $level->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $presenter->attachLevel($level, $adminExact, $forPublic);
        }

        if ($course->relationLoaded('educationalPaths')) {
            foreach ($course->educationalPaths as $path) {
                if ($refLocales !== []) {
                    $path->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
                }
                $presenter->attachEducationalPath($path, $adminExact, $forPublic);
            }
        }

        if ($course->relationLoaded('subject') && $course->subject) {
            if ($refLocales !== []) {
                $course->subject->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $presenter->attachNamed($course->subject, \App\Support\TranslationCompleteness::ENTITY_SUBJECT, ['name', 'description'], $adminExact, $forPublic);
        }

        if ($course->relationLoaded('schoolType') && $course->schoolType) {
            if ($refLocales !== []) {
                $course->schoolType->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $presenter->attachNamed($course->schoolType, \App\Support\TranslationCompleteness::ENTITY_SCHOOL_TYPE, ['name', 'description'], $adminExact, $forPublic);
        }

        if ($course->relationLoaded('quizzes')) {
            $locales = $presenter->localesForLearning($course->language_code);
            if ($locales !== []) {
                $course->quizzes->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
            }
            $course->setRelation('quizzes', $course->quizzes->map(
                fn (Quiz $quiz) => $presenter->attachQuizTranslation($quiz, $course->language_code, $adminExact, $forPublic)
            ));
        }

        CourseCurrencyResolver::applyToCourse($course);
    }

    /**
     * Resolve locale text on already-loaded nested models. Query count stays flat:
     * translations are eager-loaded once per model type.
     *
     * @param  LengthAwarePaginator<int, Model>|Collection<int, Model>|iterable<int, Model>|Model  $roots
     */
    public static function presentNestedLoaded(mixed $roots, Request $request, bool $forPublic = true): void
    {
        $items = self::modelsFrom($roots);
        CourseCurrencyResolver::applyToCourses($items);
        $nested = [];
        $seen = [];
        $languages = [];

        foreach ($items as $root) {
            self::collectNested($root, $nested, $seen, $languages, true, $root instanceof Course ? $root->language_code : null);
        }

        self::presentCollected(array_values($nested), $languages, $request, $forPublic);
    }

    /**
     * @param  LengthAwarePaginator<int, Model>|Collection<int, Model>|iterable<int, Model>|Model  $roots
     * @return list<Model>
     */
    private static function modelsFrom(mixed $roots): array
    {
        if ($roots instanceof Model) {
            return [$roots];
        }
        if ($roots instanceof LengthAwarePaginator) {
            return $roots->getCollection()->all();
        }
        if ($roots instanceof Collection) {
            return $roots->all();
        }

        return array_values(array_filter(is_iterable($roots) ? [...$roots] : [], fn ($row) => $row instanceof Model));
    }

    /**
     * @param  array<int, Model>  $nested
     * @param  array<int, true>  $seen
     * @param  array<int, string|null>  $languages
     */
    private static function collectNested(Model $model, array &$nested, array &$seen, array &$languages, bool $isRoot, ?string $courseLanguage): void
    {
        $language = $courseLanguage;
        if ($model instanceof Course) {
            CourseCurrencyResolver::applyToCourse($model);
            if (is_string($model->language_code) && $model->language_code !== '') {
                $language = $model->language_code;
            }
        } elseif (($model instanceof Lesson || $model instanceof Quiz) && $model->relationLoaded('course') && $model->course) {
            $language = $model->course->language_code ?: $language;
        }

        if (! $isRoot) {
            $objectKey = spl_object_id($model);
            if (isset($seen[$objectKey])) {
                return;
            }
            $seen[$objectKey] = true;
            if (self::isTranslatable($model)) {
                $nested[$objectKey] = $model;
                $languages[$objectKey] = $language;
            }
        }

        foreach ($model->getRelations() as $relation) {
            if ($relation instanceof Model) {
                self::collectNested($relation, $nested, $seen, $languages, false, $language);
            } elseif ($relation instanceof Collection) {
                foreach ($relation as $child) {
                    if ($child instanceof Model) {
                        self::collectNested($child, $nested, $seen, $languages, false, $language);
                    }
                }
            }
        }
    }

    private static function isTranslatable(Model $model): bool
    {
        return $model instanceof Course
            || $model instanceof Lesson
            || $model instanceof Quiz
            || $model instanceof QuizQuestion
            || $model instanceof QuizOption
            || $model instanceof Content
            || $model instanceof ContentTopic
            || $model instanceof EducationalStage
            || $model instanceof EducationalPath
            || $model instanceof Level
            || $model instanceof Subject
            || $model instanceof SchoolType
            || $model instanceof Semester
            || $model instanceof Currency;
    }

    /**
     * @param  list<Model>  $models
     * @param  array<int, string|null>  $languages
     */
    private static function presentCollected(array $models, array $languages, Request $request, bool $forPublic): void
    {
        if ($models === []) {
            return;
        }

        $presenter = app(EntityTranslationPresenter::class);
        $refLocales = $presenter->localesToEagerLoadForReference();
        $adminTaxonomy = self::adminExactReference($request);
        $groups = [];
        foreach ($models as $model) {
            $groups[$model::class][] = $model;
        }

        foreach ($groups as $class => $rows) {
            $eloquent = \Illuminate\Database\Eloquent\Collection::make($rows);
            if ($class === Course::class) {
                self::eagerLoadCourseTranslations($eloquent);
                foreach ($eloquent as $course) {
                    $adminExact = self::canManageCourse($request, $course);
                    $presenter->attachCourseTranslation($course, $adminExact, $forPublic && ! $adminExact);
                }
                continue;
            }

            $locales = in_array($class, [Lesson::class, Quiz::class, QuizQuestion::class, QuizOption::class], true)
                ? array_values(array_unique(array_filter(array_merge(
                    $refLocales,
                    array_map(fn (Model $row) => $languages[spl_object_id($row)] ?? null, $rows),
                ))))
                : $refLocales;

            if ($locales !== []) {
                $eloquent->load(['translations' => fn ($query) => $query->whereIn('locale', $locales)]);
            }

            foreach ($eloquent as $row) {
                $language = $languages[spl_object_id($row)] ?? null;
                match (true) {
                    $row instanceof EducationalStage => $presenter->attachEducationalStage($row, $adminTaxonomy, $forPublic),
                    $row instanceof EducationalPath => $presenter->attachEducationalPath($row, $adminTaxonomy, $forPublic),
                    $row instanceof Level => $presenter->attachLevel($row, $adminTaxonomy, $forPublic),
                    $row instanceof Subject => $presenter->attachNamed($row, TranslationCompleteness::ENTITY_SUBJECT, ['name', 'description'], $adminTaxonomy, $forPublic),
                    $row instanceof SchoolType => $presenter->attachNamed($row, TranslationCompleteness::ENTITY_SCHOOL_TYPE, ['name', 'description'], $adminTaxonomy, $forPublic),
                    $row instanceof Semester => $presenter->attachNamed($row, TranslationCompleteness::ENTITY_SEMESTER, ['name'], $adminTaxonomy, $forPublic),
                    $row instanceof Currency => $presenter->attachNamed($row, TranslationCompleteness::ENTITY_CURRENCY, ['name', 'symbol'], $adminTaxonomy, $forPublic),
                    $row instanceof Content => $presenter->attachContentTranslation($row, self::adminExactContent($request, $row), $forPublic),
                    $row instanceof ContentTopic => $presenter->attachNamed($row, TranslationCompleteness::ENTITY_CONTENT_TOPIC, ['name'], $adminTaxonomy, $forPublic),
                    $row instanceof Lesson => $presenter->attachLessonTranslation(
                        $row,
                        $language,
                        $row->relationLoaded('course') && $row->course ? self::canManageCourse($request, $row->course) : self::adminExactReference($request),
                        $forPublic,
                    ),
                    $row instanceof Quiz => $presenter->attachQuizTranslation(
                        $row,
                        $language,
                        $row->relationLoaded('course') && $row->course ? self::canManageCourse($request, $row->course) : self::adminExactReference($request),
                        $forPublic,
                    ),
                    $row instanceof QuizQuestion => $presenter->attachQuizQuestionTranslation($row, $language, self::adminExactReference($request), $forPublic),
                    $row instanceof QuizOption => $presenter->attachQuizOptionTranslation($row, $language, self::adminExactReference($request), $forPublic),
                    default => null,
                };
            }
        }
    }
}