<?php

namespace App\Support;

use App\Models\Course;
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

        if (RoleHelper::isTeacher($user) && (int) $course->instructor_id === (int) $user->id) {
            return true;
        }

        return false;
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
            $adminExact = self::canManageCourse($request, $course);

            return $presenter->attachCourseTranslation($course, $adminExact, $forPublic);
        });
    }
}