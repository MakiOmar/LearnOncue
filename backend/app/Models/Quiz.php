<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'title_ar',
        'title_en',
        'description',
        'description_ar',
        'description_en',
        'course_id',
        'lesson_id',
        'type',
        'time_limit_minutes',
        'max_attempts',
        'passing_score',
        'shuffle_questions',
        'shuffle_options',
        'show_correct_answers',
        'show_explanations',
        'allow_review',
        'status',
        'settings',
        'available_from',
        'available_until',
        'published_at',
    ];

    protected $casts = [
        'passing_score' => 'decimal:2',
        'shuffle_questions' => 'boolean',
        'shuffle_options' => 'boolean',
        'show_correct_answers' => 'boolean',
        'show_explanations' => 'boolean',
        'allow_review' => 'boolean',
        'settings' => 'array',
        'available_from' => 'datetime',
        'available_until' => 'datetime',
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Quiz $quiz) {
            foreach (['description', 'description_ar', 'description_en'] as $field) {
                if (is_string($quiz->{$field})) {
                    $quiz->{$field} = \App\Support\HtmlSanitizer::sanitize($quiz->{$field});
                }
            }
        });
    }

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(QuizTranslation::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('order_index');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->lte(now());
    }

    public function scopeByCourse($query, $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    public function scopeByLesson($query, $lessonId)
    {
        return $query->where('lesson_id', $lessonId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeAvailable($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('available_from')
              ->orWhere('available_from', '<=', now());
        })->where(function ($q) {
            $q->whereNull('available_until')
              ->orWhere('available_until', '>=', now());
        });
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

    public function getTotalQuestionsAttribute()
    {
        return $this->questions()->count();
    }

    public function getTotalPointsAttribute()
    {
        return $this->questions()->sum('points');
    }

    public function getIsAvailableAttribute()
    {
        $now = now();
        
        if ($this->available_from && $this->available_from > $now) {
            return false;
        }
        
        if ($this->available_until && $this->available_until < $now) {
            return false;
        }
        
        return true;
    }

    public function getTimeLimitFormattedAttribute()
    {
        if (!$this->time_limit_minutes) return null;
        
        $hours = floor($this->time_limit_minutes / 60);
        $minutes = $this->time_limit_minutes % 60;
        
        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }

    // Methods
    public function getAttemptForUser($userId)
    {
        return $this->attempts()
            ->where('user_id', $userId)
            ->orderBy('attempt_number', 'desc')
            ->first();
    }

    public function getUserAttempts($userId)
    {
        return $this->attempts()
            ->where('user_id', $userId)
            ->orderBy('attempt_number')
            ->get();
    }

    public function canAttempt($userId)
    {
        if (!$this->is_available) {
            return false;
        }

        $attempts = $this->getUserAttempts($userId);
        
        // Block duplicate in-progress attempts
        if ($attempts->where('status', 'in_progress')->count() > 0) {
            return false;
        }

        // Unlimited attempts when max_attempts is 0 or -1
        if ($this->max_attempts <= 0) {
            return true;
        }

        $completedCount = $attempts->where('status', 'completed')->count();
        if ($completedCount >= $this->max_attempts) {
            return false;
        }

        return true;
    }

    public function getBestAttempt($userId)
    {
        return $this->attempts()
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->orderBy('score', 'desc')
            ->first();
    }

    public function getAverageScore($userId)
    {
        $attempts = $this->attempts()
            ->where('user_id', $userId)
            ->where('status', 'completed')
            ->get();

        if ($attempts->isEmpty()) {
            return 0;
        }

        return $attempts->avg('score');
    }

    public function hasPassed($userId)
    {
        $bestAttempt = $this->getBestAttempt($userId);
        
        if (!$bestAttempt) {
            return false;
        }

        return $bestAttempt->percentage >= $this->passing_score;
    }

    public function getQuestionsForAttempt($shuffle = null)
    {
        $questions = $this->questions()->with('options')->orderBy('order_index')->get();

        $questions = $this->applyQuestionPools($questions);

        if ($shuffle ?? $this->shuffle_questions) {
            return $questions->shuffle()->values();
        }

        return $questions->sortBy('order_index')->values();
    }

    /**
     * Apply optional question pool sampling from quiz/question settings.
     */
    protected function applyQuestionPools($questions)
    {
        $poolCount = $this->settings['question_pool_count'] ?? null;
        if ($poolCount && $questions->count() > (int) $poolCount) {
            return $questions->shuffle()->take((int) $poolCount)->values();
        }

        $poolGroups = collect($this->settings['pool_groups'] ?? [])->filter(fn ($g) => isset($g['group'], $g['count']));
        if ($poolGroups->isEmpty()) {
            return $questions;
        }

        $selected = collect();
        foreach ($poolGroups as $pool) {
            $groupQuestions = $questions->filter(
                fn ($q) => ($q->settings['pool_group'] ?? null) === $pool['group']
            );
            if ($groupQuestions->isNotEmpty()) {
                $selected = $selected->merge(
                    $groupQuestions->shuffle()->take(min((int) $pool['count'], $groupQuestions->count()))
                );
            }
        }

        $ungrouped = $questions->filter(fn ($q) => empty($q->settings['pool_group']));
        if ($selected->isEmpty()) {
            return $questions;
        }

        return $selected->merge($ungrouped)->unique('id')->values();
    }

    public function calculateScore($answers)
    {
        $totalPoints = 0;
        $earnedPoints = 0;
        
        foreach ($this->questions as $question) {
            $totalPoints += $question->points;
            
            if (isset($answers[$question->id])) {
                $earnedPoints += $question->calculateScore($answers[$question->id]);
            }
        }
        
        return [
            'earned_points' => $earnedPoints,
            'total_points' => $totalPoints,
            'percentage' => $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0,
        ];
    }
}
