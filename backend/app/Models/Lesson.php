<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'title_ar',
        'title_en',
        'description',
        'description_ar',
        'description_en',
        'slug',
        'course_id',
        'type',
        'content',
        'video_url',
        'video_provider',
        'video_asset_id',
        'audio_url',
        'document_url',
        'file_url',
        'interactive_content',
        'attachments',
        'duration_minutes',
        'order_index',
        'status',
        'is_preview',
        'is_published',
        'is_free',
        'price',
        'thumbnail',
        'learning_objectives',
        'resources',
        'scheduled_at',
        'published_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'attachments' => 'array',
        'learning_objectives' => 'array',
        'resources' => 'array',
        'is_preview' => 'boolean',
        'is_published' => 'boolean',
        'is_free' => 'boolean',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(LessonTranslation::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function quiz(): HasOne
    {
        return $this->hasOne(Quiz::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(CoursePurchase::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Lesson $lesson) {
            foreach (['description', 'description_ar', 'description_en', 'content', 'interactive_content'] as $field) {
                if (is_string($lesson->{$field})) {
                    $lesson->{$field} = \App\Support\HtmlSanitizer::sanitize($lesson->{$field});
                }
            }

            $publish = null;
            if ($lesson->isDirty('status')) {
                $publish = $lesson->status === 'published';
            } elseif ($lesson->isDirty('is_published')) {
                $publish = (bool) $lesson->is_published;
            } elseif (! $lesson->exists) {
                $publish = $lesson->status === 'published' || (bool) $lesson->is_published;
            }

            if ($publish === true) {
                $lesson->status = 'published';
                $lesson->is_published = true;
                if (! $lesson->published_at) {
                    $lesson->published_at = now();
                }
            } elseif ($publish === false) {
                if ($lesson->status !== 'archived') {
                    $lesson->status = 'draft';
                }
                $lesson->is_published = false;
            }
        });
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function hideBodyFields(): self
    {
        $this->makeHidden([
            'content',
            'video_url',
            'audio_url',
            'document_url',
            'file_url',
            'interactive_content',
            'attachments',
            'resources',
        ]);

        if (is_array($this->translation ?? null)) {
            $translation = $this->translation;
            unset($translation['content']);
            $this->setAttribute('translation', $translation);
        }

        return $this;
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeByCourse($query, $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopePreview($query)
    {
        return $query->where('is_preview', true);
    }

    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    public function scopePaid($query)
    {
        return $query->where('is_free', false);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order_index');
    }

    public function scopeScheduled($query)
    {
        return $query->whereNotNull('scheduled_at')
            ->where('scheduled_at', '>', now());
    }

    // Accessors
    public function getDisplayTitleAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->title_ar : $this->title_en ?? $this->title;
    }

    public function getDisplayDescriptionAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->description_ar : $this->description_en ?? $this->description;
    }

    public function getDurationFormattedAttribute()
    {
        $hours = floor($this->duration_minutes / 60);
        $minutes = $this->duration_minutes % 60;
        
        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }

    public function getIsLiveAttribute()
    {
        return $this->type === 'live' && $this->scheduled_at && $this->scheduled_at > now();
    }

    public function getIsLiveNowAttribute()
    {
        if ($this->type !== 'live' || !$this->scheduled_at) return false;
        
        $start = $this->scheduled_at;
        $end = $start->addMinutes($this->duration_minutes);
        
        return now()->between($start, $end);
    }

    // Methods
    public function getProgressForUser($userId)
    {
        return $this->progress()->where('user_id', $userId)->first();
    }

    public function markAsCompleted($userId)
    {
        $progress = $this->getProgressForUser($userId);
        
        if ($progress) {
            $progress->update([
                'status' => 'completed',
                'progress_percentage' => 100,
                'completed_at' => now(),
            ]);
        } else {
            $this->progress()->create([
                'user_id' => $userId,
                'status' => 'completed',
                'progress_percentage' => 100,
                'completed_at' => now(),
            ]);
        }

        // Update course progress
        $this->course->updateStats();
    }

    public function updateProgress($userId, $percentage, $timeSpent = 0)
    {
        $progress = $this->getProgressForUser($userId);
        
        if ($progress) {
            $progress->update([
                'status' => $percentage >= 100 ? 'completed' : 'in_progress',
                'progress_percentage' => min(100, max(0, $percentage)),
                'time_spent_seconds' => $progress->time_spent_seconds + $timeSpent,
                'last_accessed_at' => now(),
                'completed_at' => $percentage >= 100 ? now() : null,
            ]);
        } else {
            $this->progress()->create([
                'user_id' => $userId,
                'status' => $percentage >= 100 ? 'completed' : 'in_progress',
                'progress_percentage' => min(100, max(0, $percentage)),
                'time_spent_seconds' => $timeSpent,
                'last_accessed_at' => now(),
                'completed_at' => $percentage >= 100 ? now() : null,
            ]);
        }
    }

    public function canAccess($userId)
    {
        $user = $userId ? \App\Models\User::find($userId) : null;

        return app(\App\Services\LessonAccessService::class)->canReadLesson($user, $this);
    }

    public function getNextLesson()
    {
        return $this->course->lessons()
            ->where('order_index', '>', $this->order_index)
            ->orderBy('order_index')
            ->first();
    }

    public function getPreviousLesson()
    {
        return $this->course->lessons()
            ->where('order_index', '<', $this->order_index)
            ->orderBy('order_index', 'desc')
            ->first();
    }
}
