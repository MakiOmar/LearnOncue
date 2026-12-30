<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolTypeTranslation extends Model
{
    protected $fillable = [
        'school_type_id',
        'locale',
        'name',
        'description',
    ];

    public function schoolType(): BelongsTo
    {
        return $this->belongsTo(SchoolType::class);
    }
}
