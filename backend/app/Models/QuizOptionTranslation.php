<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizOptionTranslation extends Model
{
    protected $fillable = [
        'quiz_option_id',
        'locale',
        'option_text',
        'explanation',
    ];

    public function quizOption(): BelongsTo
    {
        return $this->belongsTo(QuizOption::class);
    }
}