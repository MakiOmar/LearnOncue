<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Currency;
use App\Models\CurrencySetting;
use Illuminate\Support\Collection;

class CourseCurrencyResolver
{
    /** @var array<int, Currency|null> */
    private static array $byCourseCurrencyId = [];

    private static ?Currency $siteDefault = null;

    private static bool $siteDefaultResolved = false;

    public const API_COLUMNS = 'id,code,symbol,position,decimal_places,decimal_separator,thousands_separator';

    public static function siteDefault(): ?Currency
    {
        if (! self::$siteDefaultResolved) {
            self::$siteDefault = CurrencySetting::getDefaultCurrency() ?? Currency::getDefault();
            self::$siteDefaultResolved = true;
        }

        return self::$siteDefault;
    }

    public static function forCourse(Course $course): ?Currency
    {
        if ($course->relationLoaded('currency') && $course->currency) {
            return $course->currency;
        }

        if ($course->currency_id) {
            $id = (int) $course->currency_id;
            if (! array_key_exists($id, self::$byCourseCurrencyId)) {
                self::$byCourseCurrencyId[$id] = Currency::query()->find($id);
            }

            return self::$byCourseCurrencyId[$id];
        }

        return self::siteDefault();
    }

    public static function applyToCourse(Course $course): void
    {
        $resolved = self::forCourse($course);
        if ($resolved) {
            $course->setRelation('currency', $resolved);
        }
    }

    /**
     * @param  iterable<int, Course>|Collection<int, Course>  $courses
     */
    public static function applyToCourses(iterable $courses): void
    {
        foreach ($courses as $course) {
            if ($course instanceof Course) {
                self::applyToCourse($course);
            }
        }
    }

    public static function flushMemo(): void
    {
        self::$byCourseCurrencyId = [];
        self::$siteDefault = null;
        self::$siteDefaultResolved = false;
    }
}