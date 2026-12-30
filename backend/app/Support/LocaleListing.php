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
        self::constrainTranslation($query, 'translations', 'title', $locale);
    }

    public static function constrainLessons(Builder $query, ?string $locale = null): void
    {
        self::constrainTranslation($query, 'translations', 'title', $locale);
    }

    public static function constrainQuizzes(Builder $query, ?string $locale = null): void
    {
        self::constrainTranslation($query, 'translations', 'title', $locale);
    }

    public static function constrainContent(Builder $query, ?string $locale = null): void
    {
        self::constrainTranslation($query, 'translations', 'title', $locale);
    }

    public static function constrainReference(Builder $query, ?string $locale = null): void
    {
        self::constrainTranslation($query, 'translations', 'name', $locale);
    }

    public static function constrainSettings(Builder $query, ?string $locale = null): void
    {
        self::constrainTranslation($query, 'translations', 'site_name', $locale);
    }

    public static function searchTranslation(Builder $query, string $field, string $term, ?string $locale = null): void
    {
        $locale = $locale ?? self::locale();
        $like = '%'.$term.'%';
        $query->whereHas('translations', function (Builder $translations) use ($locale, $field, $like) {
            $translations->where('locale', $locale)
                ->where($field, 'like', $like);
        });
    }

    /**
     * @param  list<string>  $fields
     */
    public static function searchAnyTranslation(Builder $query, array $fields, string $term, ?string $locale = null): void
    {
        $locale = $locale ?? self::locale();
        $like = '%'.$term.'%';
        $query->whereHas('translations', function (Builder $translations) use ($locale, $fields, $like) {
            $translations->where('locale', $locale)->where(function (Builder $match) use ($fields, $like) {
                foreach ($fields as $index => $field) {
                    $index === 0
                        ? $match->where($field, 'like', $like)
                        : $match->orWhere($field, 'like', $like);
                }
            });
        });
    }

    public static function orderByTranslation(Builder $query, string $table, string $foreignKey, string $field, string $direction = 'asc', ?string $locale = null): void
    {
        foreach ([$table, $foreignKey, $field] as $identifier) {
            if (! preg_match('/^[a-z_]+$/', $identifier)) {
                return;
            }
        }

        $locale = $locale ?? self::locale();
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        $parent = $query->getModel()->getTable();
        $query->orderByRaw(
            '(select '.$field.' from '.$table.' where '.$table.'.'.$foreignKey.' = '.$parent.'.id and '.$table.'.locale = ? limit 1) '.$direction,
            [$locale],
        );
    }

    public static function courseHasLocale(object $course, ?string $locale = null): bool
    {
        $translation = $course->translation ?? null;
        if (is_array($translation)) {
            return empty($translation['is_missing']);
        }

        return false;
    }

    private static function constrainTranslation(Builder $query, string $relation, string $field, ?string $locale): void
    {
        $locale = $locale ?? self::locale();
        $query->whereHas($relation, function (Builder $translations) use ($locale, $field) {
            $translations->where('locale', $locale)
                ->whereNotNull($field)
                ->where($field, '!=', '');
        });
    }
}
