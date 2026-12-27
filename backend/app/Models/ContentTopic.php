<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContentTopic extends Model
{
    use HasFactory;

    protected $fillable = [
        'content_id',
        'topic_name_ar',
        'topic_name_en',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(ContentTopicTranslation::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    // Scopes
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->topic_name_ar : $this->topic_name_en ?? $this->topic_name_ar;
    }
} 