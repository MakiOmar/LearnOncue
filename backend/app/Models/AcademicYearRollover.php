<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicYearRollover extends Model
{
    protected $fillable = [
        'from_year',
        'to_year',
        'status',
        'enrollments_deactivated',
        'payments_expired',
        'requests_expired',
        'error',
    ];
}
