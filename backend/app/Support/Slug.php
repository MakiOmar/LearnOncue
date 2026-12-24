<?php

namespace App\Support;

use Illuminate\Support\Str;

class Slug
{
    public static function make(string $value, string $fallbackPrefix = 'item'): string
    {
        $slug = Str::slug($value);

        if ($slug !== '') {
            return $slug;
        }

        $ascii = preg_replace('/[^\p{L}\p{N}]+/u', '-', trim($value)) ?? '';
        $ascii = trim(mb_strtolower($ascii), '-');

        if ($ascii !== '') {
            return $ascii;
        }

        return $fallbackPrefix.'-'.Str::lower(Str::random(8));
    }

    public static function unique(string $value, callable $exists, string $fallbackPrefix = 'item'): string
    {
        $base = self::make($value, $fallbackPrefix);
        $slug = $base;
        $counter = 1;

        while ($exists($slug)) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
