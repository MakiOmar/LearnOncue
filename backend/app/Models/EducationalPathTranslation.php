<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EducationalPathTranslation extends Model
{
    protected $fillable = [
        'educational_path_id',
        'locale',
        'name',
    ];

    public function educationalPath(): BelongsTo
    {
        return $this->belongsTo(EducationalPath::class);
    }
}