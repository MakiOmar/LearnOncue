<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EducationalStageTranslation extends Model
{
    protected $fillable = [
        'educational_stage_id',
        'locale',
        'name',
        'description',
    ];

    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }
}