<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class LocaleListing
{
    public static function locale(): string
    {
        return ContentLocaleContext::fromContainer()->resolved;
    }

    public static function constrainCourses(Builder $query, ?string $locale = null): void
    {
        self::constrainLearning($query, 'translations', 'title_'.($locale ?? self::locale()), 'title', $locale);
    }

    public static function constrainLessons(Builder $query, ?string $locale = null): void
    {
        self::constrainLearning($query, 'translations', 'title_'.($locale ?? self::locale()), 'title', $locale);
    }

    public static function constrainQuizzes(Builder $query, ?string $locale = null): void
    {
        self::constrainLearning($query, 'translations', 'title_'.($locale ?? self::locale()), 'title', $locale);
    }

    public static function constrainContent(Builder $query, ?string $locale = null): void
    {
        $locale = $locale ?? self::locale();
        $query->where(function (Builder $outer) use ($locale) {
            $outer->whereHas('translations', function (Builder $translations) use ($locale) {
                $translations->where('locale', $locale)
                    ->whereNotNull('title')
                    ->where('title', '!=', '');
            });
            if (in_array($locale, ['ar', 'en'], true)) {
                $column = 'title_'.$locale;
                $outer->orWhere(function (Builder $legacy) use ($locale, $column) {
                    $legacy->whereDoesntHave('translations', fn (Builder $translations) => $translations->where('locale', $locale))
                        ->whereNotNull($column)
                        ->where($column, '!=', '');
                });
            }
        });
    }

    public static function constrainBilingualNames(Builder $query, ?string $locale = null): void
    {
        $locale = $locale ?? self::locale();
        if (! in_array($locale, ['ar', 'en'], true)) {
            $query->whereRaw('0 = 1');

            return;
        }

        $column = 'name_'.$locale;
        $query->whereNotNull($column)->where($column, '!=', '');
    }

    public static function constrainReference(Builder $query, ?string $locale = null): void
    {
        $locale = $locale ?? self::locale();
        $default = ActiveSiteLocales::deploymentDefault();

        $query->where(function (Builder $outer) use ($locale, $default) {
            $outer->whereHas('translations', function (Builder $translations) use ($locale) {
                $translations->where('locale', $locale)
                    ->whereNotNull('name')
                    ->where('name', '!=', '');
            });

            $outer->orWhere(function (Builder $legacy) use ($locale, $default) {
                $legacy->whereDoesntHave('translations', fn (Builder $translations) => $translations->where('locale', $locale))
                    ->where(function (Builder $names) use ($locale, $default) {
                        if (in_array($locale, ['ar', 'en'], true)) {
                            $column = 'name_'.$locale;
                            $names->whereNotNull($column)->where($column, '!=', '');
                        }
                        if ($locale === $default) {
                            $names->orWhere(function (Builder $name) {
                                $name->whereNotNull('name')->where('name', '!=', '');
                            });
                        }
                    });
            });
        });
    }

    public static function courseHasLocale(object $course, ?string $locale = null): bool
    {
        $locale = $locale ?? self::locale();
        $translation = $course->translation ?? null;
        if (is_array($translation)) {
            return empty($translation['is_missing']);
        }

        return false;
    }

    private static function constrainLearning(Builder $query, string $relation, string $legacyColumn, string $field, ?string $locale): void
    {
        $locale = $locale ?? self::locale();
        $query->where(function (Builder $outer) use ($relation, $legacyColumn, $field, $locale) {
            $outer->whereHas($relation, function (Builder $translations) use ($locale, $field) {
                $translations->where('locale', $locale)
                    ->whereNotNull($field)
                    ->where($field, '!=', '');
            });

            if (! in_array($locale, ['ar', 'en'], true)) {
                return;
            }

            $outer->orWhere(function (Builder $legacy) use ($relation, $legacyColumn, $locale) {
                $legacy->whereDoesntHave($relation, fn (Builder $translations) => $translations->where('locale', $locale))
                    ->whereNotNull($legacyColumn)
                    ->where($legacyColumn, '!=', '');
            });
        });
    }
}
