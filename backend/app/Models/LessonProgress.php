<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonProgress extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'lesson_id',
        'status',
        'progress_percentage',
        'time_spent_seconds',
        'watch_time_seconds',
        'started_at',
        'completed_at',
        'last_accessed_at',
        'progress_data',
        'notes',
    ];

    protected $casts = [
        'progress_percentage' => 'decimal:2',
        'progress_data' => 'array',
        'notes' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'last_accessed_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByLesson($query, $lessonId)
    {
        return $query->where('lesson_id', $lessonId);
    }

    public function scopeByCourse($query, $courseId)
    {
        return $query->whereHas('lesson', function ($q) use ($courseId) {
            $q->where('course_id', $courseId);
        });
    }

    // Accessors
    public function getIsCompletedAttribute()
    {
        return $this->status === 'completed' || $this->progress_percentage >= 100;
    }

    public function getIsInProgressAttribute()
    {
        return $this->status === 'in_progress';
    }

    public function getIsNotStartedAttribute()
    {
        return $this->status === 'not_started';
    }

    public function getTimeSpentFormattedAttribute()
    {
        $hours = floor($this->time_spent_seconds / 3600);
        $minutes = floor(($this->time_spent_seconds % 3600) / 60);
        $seconds = $this->time_spent_seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm %ds', $hours, $minutes, $seconds);
        } elseif ($minutes > 0) {
            return sprintf('%dm %ds', $minutes, $seconds);
        } else {
            return sprintf('%ds', $seconds);
        }
    }

    public function getWatchTimeFormattedAttribute()
    {
        $hours = floor($this->watch_time_seconds / 3600);
        $minutes = floor(($this->watch_time_seconds % 3600) / 60);
        $seconds = $this->watch_time_seconds % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm %ds', $hours, $minutes, $seconds);
        } elseif ($minutes > 0) {
            return sprintf('%dm %ds', $minutes, $seconds);
        } else {
            return sprintf('%ds', $seconds);
        }
    }

    // Methods
    public function start()
    {
        $this->update([
            'status' => 'in_progress',
            'started_at' => $this->started_at ?? now(),
            'last_accessed_at' => now(),
        ]);
    }

    public function complete()
    {
        $this->update([
            'status' => 'completed',
            'progress_percentage' => 100,
            'completed_at' => now(),
            'last_accessed_at' => now(),
        ]);

        // Update course enrollment progress
        $this->updateCourseProgress();
    }

    public function updateProgress($percentage, $timeSpent = 0, $watchTime = 0)
    {
        $this->update([
            'status' => $percentage >= 100 ? 'completed' : 'in_progress',
            'progress_percentage' => min(100, max(0, $percentage)),
            'time_spent_seconds' => $this->time_spent_seconds + $timeSpent,
            'watch_time_seconds' => $this->watch_time_seconds + $watchTime,
            'last_accessed_at' => now(),
            'completed_at' => $percentage >= 100 ? now() : null,
        ]);

        // Update course enrollment progress
        $this->updateCourseProgress();
    }

    public function updateCourseProgress()
    {
        $course = $this->lesson->course;
        $enrollment = $course->enrollments()->where('user_id', $this->user_id)->first();
        
        if ($enrollment) {
            $enrollment->updateProgress();
        }
    }

    public function addNote($note)
    {
        $notes = $this->notes ?? [];
        $notes[] = [
            'note' => $note,
            'created_at' => now()->toISOString(),
        ];
        
        $this->update(['notes' => $notes]);
    }

    public function getNotes()
    {
        return $this->notes ?? [];
    }

    public function setProgressData($key, $value = null)
    {
        $progressData = $this->progress_data ?? [];
        
        if (is_array($key)) {
            $progressData = array_merge($progressData, $key);
        } else {
            $progressData[$key] = $value;
        }
        
        $this->update(['progress_data' => $progressData]);
    }

    public function getProgressData($key = null)
    {
        if ($key) {
            return $this->progress_data[$key] ?? null;
        }
        return $this->progress_data ?? [];
    }

    public function getCompletionRate()
    {
        $lesson = $this->lesson;
        
        switch ($lesson->type) {
            case 'video':
            case 'audio':
                $totalDuration = $lesson->duration_minutes * 60; // Convert to seconds
                return $totalDuration > 0 ? min(100, ($this->watch_time_seconds / $totalDuration) * 100) : 0;
            
            case 'text':
            case 'document':
                return $this->progress_percentage;
            
            case 'interactive':
                $interactiveData = $this->getProgressData('interactive');
                return $interactiveData['completion_rate'] ?? $this->progress_percentage;
            
            default:
                return $this->progress_percentage;
        }
    }

    public function getTimeRemaining()
    {
        $lesson = $this->lesson;
        
        if ($lesson->type === 'video' || $lesson->type === 'audio') {
            $totalDuration = $lesson->duration_minutes * 60;
            $remaining = $totalDuration - $this->watch_time_seconds;
            return max(0, $remaining);
        }
        
        return 0;
    }

    public function getTimeRemainingFormatted()
    {
        $remaining = $this->getTimeRemaining();
        
        if ($remaining <= 0) {
            return 'Completed';
        }
        
        $hours = floor($remaining / 3600);
        $minutes = floor(($remaining % 3600) / 60);
        $seconds = $remaining % 60;

        if ($hours > 0) {
            return sprintf('%dh %dm %ds', $hours, $minutes, $seconds);
        } elseif ($minutes > 0) {
            return sprintf('%dm %ds', $minutes, $seconds);
        } else {
            return sprintf('%ds', $seconds);
        }
    }

    public function isLastLessonInCourse()
    {
        $course = $this->lesson->course;
        $lastLesson = $course->lessons()->orderBy('order_index', 'desc')->first();
        
        return $lastLesson && $lastLesson->id === $this->lesson_id;
    }

    public function getNextLesson()
    {
        return $this->lesson->getNextLesson();
    }

    public function getPreviousLesson()
    {
        return $this->lesson->getPreviousLesson();
    }
}
