<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuizOption extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_id',
        'option_text',
        'option_text_ar',
        'option_text_en',
        'is_correct',
        'points',
        'explanation',
        'explanation_ar',
        'explanation_en',
        'media',
        'order_index',
    ];

    protected static function booted(): void
    {
        static::saving(function (QuizOption $option) {
            foreach (['option_text', 'option_text_ar', 'option_text_en', 'explanation', 'explanation_ar', 'explanation_en'] as $field) {
                if (is_string($option->{$field})) {
                    $option->{$field} = \App\Support\HtmlSanitizer::sanitize($option->{$field});
                }
            }
        });
    }

    protected $casts = [
        'points' => 'decimal:2',
        'media' => 'array',
        'is_correct' => 'boolean',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(QuizOptionTranslation::class);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class, 'question_id');
    }

    // Scopes
    public function scopeCorrect($query)
    {
        return $query->where('is_correct', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order_index');
    }

    // Accessors
    public function getDisplayOptionTextAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->option_text_ar : $this->option_text_en ?? $this->option_text;
    }

    public function getDisplayExplanationAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->explanation_ar : $this->explanation_en ?? $this->explanation;
    }
}
