<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CourseEnrollment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'academic_year',
        'level_id',
        'status',
        'progress_percentage',
        'lessons_completed',
        'total_lessons',
        'enrolled_at',
        'completed_at',
        'last_accessed_at',
        'progress_data',
    ];

    protected static function booted(): void
    {
        static::creating(function (CourseEnrollment $enrollment) {
            if (! $enrollment->academic_year) {
                $enrollment->academic_year = app(\App\Services\AcademicYearService::class)->current() ?? '2026/2027';
            }
            if (! $enrollment->level_id && $enrollment->course_id) {
                $enrollment->level_id = \App\Models\Course::query()->whereKey($enrollment->course_id)->value('level_id');
            }
        });
    }

    protected $casts = [
        'progress_percentage' => 'decimal:2',
        'progress_data' => 'array',
        'enrolled_at' => 'datetime',
        'completed_at' => 'datetime',
        'last_accessed_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByCourse($query, $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    // Accessors
    public function getIsCompletedAttribute()
    {
        return $this->status === 'completed' || $this->progress_percentage >= 100;
    }

    public function getIsActiveAttribute()
    {
        return $this->status === 'active';
    }

    // Methods
    public function updateProgress()
    {
        $course = $this->course;
        $totalLessons = $course->lessons()->published()->count();

        if ($totalLessons === 0) {
            $this->update([
                'progress_percentage' => 100,
                'lessons_completed' => 0,
                'total_lessons' => 0,
                'status' => 'completed',
                'completed_at' => now(),
            ]);
            return;
        }

        $completedLessons = $course->lessons()
            ->published()
            ->whereHas('progress', function ($query) {
                $query->where('user_id', $this->user_id)
                      ->where('status', 'completed');
            })
            ->count();

        $progressPercentage = ($completedLessons / $totalLessons) * 100;

        $canComplete = $progressPercentage >= 100 && $course->allRequiredQuizzesPassed($this->user_id);

        $this->update([
            'lessons_completed' => $completedLessons,
            'total_lessons' => $totalLessons,
            'progress_percentage' => $canComplete ? 100 : min($progressPercentage, 99.99),
            'status' => $canComplete ? 'completed' : 'active',
            'completed_at' => $canComplete ? now() : null,
            'last_accessed_at' => now(),
        ]);
    }

    public function markAsCompleted()
    {
        $this->update([
            'status' => 'completed',
            'progress_percentage' => 100,
            'completed_at' => now(),
            'last_accessed_at' => now(),
        ]);
    }

    public function getProgressData()
    {
        return $this->progress_data ?? [];
    }

    public function setProgressData($data)
    {
        $this->update(['progress_data' => $data]);
    }

    public function getLessonProgress($lessonId)
    {
        $progressData = $this->getProgressData();
        return $progressData[$lessonId] ?? null;
    }

    public function setLessonProgress($lessonId, $data)
    {
        $progressData = $this->getProgressData();
        $progressData[$lessonId] = $data;
        $this->setProgressData($progressData);
    }
}
