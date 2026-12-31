<?php

namespace App\Support;

use Illuminate\Http\Request;

class Pagination
{
    public static function catalogCap(): int
    {
        return max(1, (int) config('pagination.catalog_max', 500));
    }

    public static function perPage(Request $request, int $default = 15): int
    {
        $max = (int) config('pagination.per_page_max', 100);
        $allowed = config('pagination.per_page_allowed', [10, 15, 20, 30, 50, 100]);
        $requested = (int) $request->input('per_page', $default);

        if ($requested > $max) {
            $requested = $max;
        }

        if ($requested < 1 || ! in_array($requested, $allowed, true)) {
            return min($default, $max);
        }

        return $requested;
    }

    public static function sort($query, Request $request, array $allowed, string $default = 'created_at', string $defaultDir = 'desc')
    {
        $column = $request->input('sort_by', $default);
        $direction = $request->input('sort_order', $defaultDir);
        $direction = is_string($direction) ? strtolower($direction) : $defaultDir;

        if (! in_array($column, $allowed, true)) {
            $column = $default;
            $direction = $defaultDir;
        }

        return $query->orderBy($column, $direction === 'asc' ? 'asc' : 'desc')
            ->orderBy($query->getModel()->getQualifiedKeyName(), 'desc');
    }

    public static function like(?string $value): ?string
    {
        $value = mb_substr(trim((string) $value), 0, 100);

        return $value === '' ? null : '%'.addcslashes($value, '%_\\').'%';
    }
}
