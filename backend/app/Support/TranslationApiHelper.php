<?php

namespace App\Support;

use App\Models\Content;
use App\Models\ContentTopic;
use App\Models\Course;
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
    public function __construct(private EntityTranslationPresenter $presenter)
    {
    }

    public function canManageCourse(Request $request, Course $course): bool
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

    public function adminExactReference(Request $request): bool
    {
        return RoleHelper::isAdmin($request->user('sanctum') ?? $request->user());
    }

    public function adminExactContent(Request $request, Content $content): bool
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

    public function eagerLoadCourseTranslations(LengthAwarePaginator|Collection $courses): void
    {
        $collection = $courses instanceof LengthAwarePaginator ? $courses->getCollection() : $courses;
        $locales = $this->presenter->localesToEagerLoadForLearning($collection);

        if ($collection->isEmpty() || $locales === []) {
            return;
        }

        $collection->load([
            'translations' => fn ($query) => $query->whereIn('locale', $locales),
        ]);
    }

    public function presentCourses(Collection $courses, Request $request, bool $forPublic): Collection
    {
        return $courses->map(function (Course $course) use ($request, $forPublic) {
            return $this->presenter->attachCourseTranslation($course, $this->canManageCourse($request, $course), $forPublic);
        });
    }

  /**
   * @param  LengthAwarePaginator<Lesson>|Collection<int, Lesson>  $lessons
   */
    public function presentLessons(LengthAwarePaginator|Collection $lessons, Request $request, bool $forPublic): void
    {
        $collection = $lessons instanceof LengthAwarePaginator ? $lessons->getCollection() : $lessons;
        $collection->load(['course:id,language_code,instructor_id']);
        $locales = $this->presenter->localesToEagerLoadForLearning($collection->pluck('course')->filter());
        if ($locales !== []) {
            $collection->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }

        $collection->transform(function (Lesson $lesson) use ($request, $forPublic) {
            $adminExact = $lesson->course && $this->canManageCourse($request, $lesson->course);

            return $this->presenter->attachLessonTranslation(
                $lesson,
                $lesson->course?->language_code,
                (bool) $adminExact,
                $forPublic,
            );
        });
    }

    public function presentLessonModel(Lesson $lesson, Request $request, bool $forPublic): Lesson
    {
        $lesson->loadMissing(['course:id,language_code,instructor_id']);
        $locales = $this->presenter->localesForLearning($lesson->course?->language_code);
        if ($locales !== []) {
            $lesson->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }
        $adminExact = $lesson->course && $this->canManageCourse($request, $lesson->course);

        return $this->presenter->attachLessonTranslation($lesson, $lesson->course?->language_code, (bool) $adminExact, $forPublic);
    }

  /**
   * @param  LengthAwarePaginator<Quiz>|Collection<int, Quiz>  $quizzes
   */
    public function presentQuizzes(LengthAwarePaginator|Collection $quizzes, Request $request, bool $forPublic): void
    {
        $collection = $quizzes instanceof LengthAwarePaginator ? $quizzes->getCollection() : $quizzes;
        $collection->load(['course:id,language_code,instructor_id']);
        $locales = $this->presenter->localesToEagerLoadForLearning($collection->pluck('course')->filter());
        if ($locales !== []) {
            $collection->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }

        $collection->transform(function (Quiz $quiz) use ($request, $forPublic) {
            $adminExact = $quiz->course && $this->canManageCourse($request, $quiz->course);

            return $this->presenter->attachQuizTranslation(
                $quiz,
                $quiz->course?->language_code,
                (bool) $adminExact,
                $forPublic,
            );
        });
    }

    public function presentQuizModel(Quiz $quiz, Request $request, bool $isManager, bool $forPublic): Quiz
    {
        $quiz->loadMissing(['course:id,language_code,instructor_id']);

        return $this->presenter->attachQuizWithNested(
            $quiz,
            $quiz->course?->language_code,
            $isManager,
            $forPublic,
        );
    }

  /**
   * @param  Collection<int, QuizQuestion>  $questions
   */
    public function presentQuizQuestions(Collection $questions, ?string $courseLanguageCode, bool $adminExact, bool $forPublic): Collection
    {
        $locales = $this->presenter->localesForLearning($courseLanguageCode);
        if ($locales !== []) {
            $questions->load([
                'translations' => fn ($q) => $q->whereIn('locale', $locales),
                'options.translations' => fn ($q) => $q->whereIn('locale', $locales),
            ]);
        }

        return $questions->map(function ($question) use ( $courseLanguageCode, $adminExact, $forPublic) {
            $this->presenter->attachQuizQuestionTranslation($question, $courseLanguageCode, $adminExact, $forPublic);
            if ($question->relationLoaded('options')) {
                $question->setRelation('options', $question->options->map(
                    fn ($option) => $this->presenter->attachQuizOptionTranslation($option, $courseLanguageCode, $adminExact, $forPublic)
                ));
            }

            return $question;
        });
    }

  /**
   * @param  LengthAwarePaginator<Content>|Collection<int, Content>  $items
   */
    public function presentContent(LengthAwarePaginator|Collection $items, Request $request, bool $forPublic): void
    {
        $collection = $items instanceof LengthAwarePaginator ? $items->getCollection() : $items;
        $locales = $this->presenter->localesToEagerLoadForReference();
        if ($locales !== [] && $collection->isNotEmpty()) {
            $eloquent = $collection instanceof \Illuminate\Database\Eloquent\Collection
                ? $collection
                : \Illuminate\Database\Eloquent\Collection::make($collection->all());
            $eloquent->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }

        $collection->transform(function (Content $content) use ($request, $forPublic) {
            return $this->presenter->attachContentTranslation($content, $this->adminExactContent($request, $content), $forPublic);
        });
    }

  /**
   * @param  Collection<int, EducationalStage>  $stages
   */
    public function presentEducationalStages(Collection $stages, Request $request, bool $forPublic = true): void
    {
        $this->eagerLoadReferenceTranslations($stages);
        $adminExact = $this->adminExactReference($request);
        $stages->transform(fn (EducationalStage $stage) => $this->presenter->attachEducationalStage($stage, $adminExact, $forPublic));
    }

  /**
   * @param  Collection<int, EducationalPath>  $paths
   */
    public function presentEducationalPaths(Collection $paths, Request $request, bool $forPublic = true): void
    {
        $this->eagerLoadReferenceTranslations($paths);
        $adminExact = $this->adminExactReference($request);
        $paths->transform(fn (EducationalPath $path) => $this->presenter->attachEducationalPath($path, $adminExact, $forPublic));
    }

  /**
   * @param  Collection<int, Level>  $levels
   */
    public function presentLevels(Collection $levels, Request $request, bool $forPublic = true): void
    {
        $this->eagerLoadReferenceTranslations($levels);
        $adminExact = $this->adminExactReference($request);
        $levels->transform(fn (Level $level) => $this->presenter->attachLevel($level, $adminExact, $forPublic));
    }

    /**
     * @param  Collection<int, \App\Models\Subject>  $subjects
     */
    public function presentSubjects(Collection $subjects, Request $request, bool $forPublic = true): void
    {
        $locales = $this->presenter->localesToEagerLoadForReference();
        $eloquent = \Illuminate\Database\Eloquent\Collection::make($subjects->all());
        if ($locales !== [] && $eloquent->isNotEmpty()) {
            $eloquent->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }
        $adminExact = $this->adminExactReference($request);
        $eloquent->each(function (Subject $row) use ( $adminExact, $forPublic): void {
            $this->presenter->attachNamed($row, \App\Support\TranslationCompleteness::ENTITY_SUBJECT, ['name', 'description'], $adminExact, $forPublic);
            if ($forPublic) {
                $this->presenter->applyFeaturedImageAlt($row, 'name');
            }
        });
        $subjects->splice(0, $subjects->count(), $eloquent->all());
    }

    /**
     * @param  Collection<int, \App\Models\SchoolType>  $schoolTypes
     */
    public function presentSchoolTypes(Collection $schoolTypes, Request $request, bool $forPublic = true): void
    {
        $this->presentNamed($schoolTypes, $request, \App\Support\TranslationCompleteness::ENTITY_SCHOOL_TYPE, ['name', 'description'], $forPublic);
    }

    /**
     * @param  Collection<int, \App\Models\Semester>  $semesters
     */
    public function presentSemesters(Collection $semesters, Request $request, bool $forPublic = true): void
    {
        $this->presentNamed($semesters, $request, \App\Support\TranslationCompleteness::ENTITY_SEMESTER, ['name'], $forPublic);
    }

    /**
     * @param  Collection<int, \App\Models\Currency>  $currencies
     */
    public function presentCurrencies(Collection $currencies, Request $request, bool $forPublic = true): void
    {
        $this->presentNamed($currencies, $request, \App\Support\TranslationCompleteness::ENTITY_CURRENCY, ['name', 'symbol'], $forPublic);
    }

    private function eagerLoadReferenceTranslations(Collection $rows): void
    {
        $locales = $this->presenter->localesToEagerLoadForReference();
        if ($locales === [] || $rows->isEmpty()) {
            return;
        }

        \Illuminate\Database\Eloquent\Collection::make($rows->all())
            ->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
    }

    /**
     * @param  Collection<int, Model>  $rows
     * @param  list<string>  $fields
     */
    private function presentNamed(Collection $rows, Request $request, string $entityType, array $fields, bool $forPublic): void
    {
        $locales = $this->presenter->localesToEagerLoadForReference();
        $eloquent = \Illuminate\Database\Eloquent\Collection::make($rows->all());
        if ($locales !== [] && $eloquent->isNotEmpty()) {
            $eloquent->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
        }
        $adminExact = $this->adminExactReference($request);
        $eloquent->each(fn (Model $row) => $this->presenter->attachNamed($row, $entityType, $fields, $adminExact, $forPublic));
        $rows->splice(0, $rows->count(), $eloquent->all());
    }

    public function presentCourseNestedRelations(
        Course $course,
        Request $request,
        bool $adminExact,
        bool $forPublic,
    ): void {
        $refLocales = $this->presenter->localesToEagerLoadForReference();

        if ($course->relationLoaded('educationalStage') && $course->educationalStage) {
            $stage = $course->educationalStage;
            if ($refLocales !== []) {
                $stage->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $this->presenter->attachEducationalStage($stage, $adminExact, $forPublic);
        }

        if ($course->relationLoaded('level') && $course->level) {
            $level = $course->level;
            if ($refLocales !== []) {
                $level->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $this->presenter->attachLevel($level, $adminExact, $forPublic);
        }

        if ($course->relationLoaded('educationalPaths')) {
            foreach ($course->educationalPaths as $path) {
                if ($refLocales !== []) {
                    $path->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
                }
                $this->presenter->attachEducationalPath($path, $adminExact, $forPublic);
            }
        }

        if ($course->relationLoaded('subject') && $course->subject) {
            if ($refLocales !== []) {
                $course->subject->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $this->presenter->attachNamed($course->subject, \App\Support\TranslationCompleteness::ENTITY_SUBJECT, ['name', 'description'], $adminExact, $forPublic);
        }

        if ($course->relationLoaded('schoolType') && $course->schoolType) {
            if ($refLocales !== []) {
                $course->schoolType->load(['translations' => fn ($q) => $q->whereIn('locale', $refLocales)]);
            }
            $this->presenter->attachNamed($course->schoolType, \App\Support\TranslationCompleteness::ENTITY_SCHOOL_TYPE, ['name', 'description'], $adminExact, $forPublic);
        }

        if ($course->relationLoaded('quizzes')) {
            $locales = $this->presenter->localesForLearning($course->language_code);
            if ($locales !== []) {
                $course->quizzes->load(['translations' => fn ($q) => $q->whereIn('locale', $locales)]);
            }
            $course->setRelation('quizzes', $course->quizzes->map(
                fn (Quiz $quiz) => $this->presenter->attachQuizTranslation($quiz, $course->language_code, $adminExact, $forPublic)
            ));
        }
    }

    /**
     * Resolve locale text on already-loaded nested models. Query count stays flat:
     * translations are eager-loaded once per model type.
     *
     * @param  LengthAwarePaginator<int, Model>|Collection<int, Model>|iterable<int, Model>|Model  $roots
     */
    public function presentNestedLoaded(mixed $roots, Request $request, bool $forPublic = true): void
    {
        $items = $this->modelsFrom($roots);
        $nested = [];
        $seen = [];
        $languages = [];

        foreach ($items as $root) {
            $this->collectNested($root, $nested, $seen, $languages, true, $root instanceof Course ? $root->language_code : null);
        }

        $this->presentCollected(array_values($nested), $languages, $request, $forPublic);
    }

    /**
     * @param  LengthAwarePaginator<int, Model>|Collection<int, Model>|iterable<int, Model>|Model  $roots
     * @return list<Model>
     */
    private function modelsFrom(mixed $roots): array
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
    private function collectNested(Model $model, array &$nested, array &$seen, array &$languages, bool $isRoot, ?string $courseLanguage): void
    {
        $language = $courseLanguage;
        if ($model instanceof Course && is_string($model->language_code) && $model->language_code !== '') {
            $language = $model->language_code;
        } elseif (($model instanceof Lesson || $model instanceof Quiz) && $model->relationLoaded('course') && $model->course) {
            $language = $model->course->language_code ?: $language;
        }

        if (! $isRoot) {
            $objectKey = spl_object_id($model);
            if (isset($seen[$objectKey])) {
                return;
            }
            $seen[$objectKey] = true;
            if ($this->isTranslatable($model)) {
                $nested[$objectKey] = $model;
                $languages[$objectKey] = $language;
            }
        }

        foreach ($model->getRelations() as $relation) {
            if ($relation instanceof Model) {
                $this->collectNested($relation, $nested, $seen, $languages, false, $language);
            } elseif ($relation instanceof Collection) {
                foreach ($relation as $child) {
                    if ($child instanceof Model) {
                        $this->collectNested($child, $nested, $seen, $languages, false, $language);
                    }
                }
            }
        }
    }

    private function isTranslatable(Model $model): bool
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
    private function presentCollected(array $models, array $languages, Request $request, bool $forPublic): void
    {
        if ($models === []) {
            return;
        }

        $refLocales = $this->presenter->localesToEagerLoadForReference();
        $adminTaxonomy = $this->adminExactReference($request);
        $groups = [];
        foreach ($models as $model) {
            $groups[$model::class][] = $model;
        }

        foreach ($groups as $class => $rows) {
            $eloquent = \Illuminate\Database\Eloquent\Collection::make($rows);
            if ($class === Course::class) {
                $this->eagerLoadCourseTranslations($eloquent);
                foreach ($eloquent as $course) {
                    $adminExact = $this->canManageCourse($request, $course);
                    $this->presenter->attachCourseTranslation($course, $adminExact, $forPublic && ! $adminExact);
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
                    $row instanceof EducationalStage => $this->presenter->attachEducationalStage($row, $adminTaxonomy, $forPublic),
                    $row instanceof EducationalPath => $this->presenter->attachEducationalPath($row, $adminTaxonomy, $forPublic),
                    $row instanceof Level => $this->presenter->attachLevel($row, $adminTaxonomy, $forPublic),
                    $row instanceof Subject => $this->presenter->attachNamed($row, TranslationCompleteness::ENTITY_SUBJECT, ['name', 'description'], $adminTaxonomy, $forPublic),
                    $row instanceof SchoolType => $this->presenter->attachNamed($row, TranslationCompleteness::ENTITY_SCHOOL_TYPE, ['name', 'description'], $adminTaxonomy, $forPublic),
                    $row instanceof Semester => $this->presenter->attachNamed($row, TranslationCompleteness::ENTITY_SEMESTER, ['name'], $adminTaxonomy, $forPublic),
                    $row instanceof Currency => $this->presenter->attachNamed($row, TranslationCompleteness::ENTITY_CURRENCY, ['name', 'symbol'], $adminTaxonomy, $forPublic),
                    $row instanceof Content => $this->presenter->attachContentTranslation($row, $this->adminExactContent($request, $row), $forPublic),
                    $row instanceof ContentTopic => $this->presenter->attachNamed($row, TranslationCompleteness::ENTITY_CONTENT_TOPIC, ['name'], $adminTaxonomy, $forPublic),
                    $row instanceof Lesson => $this->presenter->attachLessonTranslation(
                        $row,
                        $language,
                        $row->relationLoaded('course') && $row->course ? $this->canManageCourse($request, $row->course) : $this->adminExactReference($request),
                        $forPublic,
                    ),
                    $row instanceof Quiz => $this->presenter->attachQuizTranslation(
                        $row,
                        $language,
                        $row->relationLoaded('course') && $row->course ? $this->canManageCourse($request, $row->course) : $this->adminExactReference($request),
                        $forPublic,
                    ),
                    $row instanceof QuizQuestion => $this->presenter->attachQuizQuestionTranslation($row, $language, $this->adminExactReference($request), $forPublic),
                    $row instanceof QuizOption => $this->presenter->attachQuizOptionTranslation($row, $language, $this->adminExactReference($request), $forPublic),
                    default => null,
                };
            }
        }
    }
}