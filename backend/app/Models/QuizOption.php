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
        'is_correct',
        'points',
        'explanation',
        'media',
        'order_index',
    ];

    protected static function booted(): void
    {
        static::saving(function (QuizOption $option) {
            foreach (['option_text', 'explanation'] as $field) {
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
        return (string) $this->option_text;
    }

    public function getDisplayExplanationAttribute()
    {
        return $this->explanation;
    }
}
