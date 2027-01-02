<?php

namespace App\Support;

class Csv
{
    public static function safe(mixed $value): mixed
    {
        // Keep spreadsheet apps from evaluating user-supplied values as formulas.
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^\+?[\d\s()-]+$/', $value)
            ? "'".$value
            : $value;
    }
}
