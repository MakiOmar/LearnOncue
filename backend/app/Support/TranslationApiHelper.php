<?php

namespace App\Support;

use App\Models\Content;
use App\Models\Course;
use App\Models\EducationalPath;
use App\Models\EducationalStage;
use App\Models\Lesson;
use App\Models\Level;
use App\Models\Quiz;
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

        foreach (['subject', 'schoolType'] as $relation) {
            if ($course->relationLoaded($relation) && $course->{$relation} instanceof Model) {
                $presenter->attachLegacyReferenceName($course->{$relation}, $adminExact, $forPublic);
            }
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
    }
}