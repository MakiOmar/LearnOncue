<?php

namespace App\Support;

use Illuminate\Http\Request;

class Pagination
{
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
}
