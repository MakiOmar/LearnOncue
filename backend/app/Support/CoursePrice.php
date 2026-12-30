<?php

namespace App\Support;

use App\Models\Course;

class CoursePrice
{
    public static function chargeAmount(Course $course): float
    {
        $price = (float) $course->price;
        $sale = $course->sale_price;

        if ($sale !== null && is_numeric($sale)) {
            $saleValue = (float) $sale;
            if ($saleValue > 0 && $saleValue < $price) {
                return round($saleValue, 2);
            }
        }

        return round($price, 2);
    }

    public static function formatted(Course $course): string
    {
        return number_format(self::chargeAmount($course), 2, '.', '');
    }
}
