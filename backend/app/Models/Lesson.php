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
        // Admin users can access everything
        $user = \App\Models\User::find($userId);
        if ($user && $user->role === 'admin') {
            return true;
        }
        
        // Check if user is enrolled in the course
        if ($this->course->canAccess($userId)) {
            return true;
        }

        // Check if lesson is free or preview
        if ($this->is_free || $this->is_preview) {
            return true;
        }

        // Check if user purchased this specific lesson
        return $this->purchases()
            ->where('user_id', $userId)
            ->where('payment_status', 'completed')
            ->exists();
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
