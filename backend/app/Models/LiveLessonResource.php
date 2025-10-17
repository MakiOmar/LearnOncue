<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveLessonResource extends Model
{
    use HasFactory;

    protected $fillable = [
        'live_lesson_id',
        'title',
        'type',
        'file_path',
        'url',
        'file_size',
        'description',
        'display_order',
        'is_downloadable'
    ];

    protected $casts = [
        'is_downloadable' => 'boolean',
        'file_size' => 'integer'
    ];

    /**
     * Relationships
     */
    public function liveLesson(): BelongsTo
    {
        return $this->belongsTo(LiveLesson::class);
    }

    /**
     * Accessors
     */
    public function getFileSizeMbAttribute(): ?float
    {
        if (!$this->file_size) {
            return null;
        }

        return round($this->file_size / 1024 / 1024, 2);
    }

    public function getFileUrlAttribute(): ?string
    {
        if ($this->url) {
            return $this->url;
        }

        if ($this->file_path) {
            return asset('storage/' . $this->file_path);
        }

        return null;
    }
}

