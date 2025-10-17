<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class LiveLesson extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'lesson_id',
        'instructor_id',
        'course_id',
        'title',
        'description',
        'topic',
        'scheduled_start_time',
        'scheduled_end_time',
        'actual_start_time',
        'actual_end_time',
        'duration_minutes',
        'timezone',
        'meeting_platform',
        'meeting_url',
        'meeting_id',
        'meeting_password',
        'room_id',
        'status',
        'max_participants',
        'current_participants',
        'is_recurring',
        'recurrence_pattern',
        'recurrence_end_date',
        'recurrence_settings',
        'is_recorded',
        'auto_record',
        'recording_url',
        'recording_duration',
        'recording_size_mb',
        'recording_available_until',
        'allow_chat',
        'allow_questions',
        'allow_polls',
        'enable_waiting_room',
        'enable_screen_share',
        'enable_whiteboard',
        'mute_participants_on_entry',
        'reminder_sent_at',
        'notification_minutes_before',
        'notification_settings',
        'total_attended',
        'total_registered',
        'attendance_rate',
        'instructor_notes',
        'cancellation_reason',
        'metadata'
    ];

    protected $casts = [
        'scheduled_start_time' => 'datetime',
        'scheduled_end_time' => 'datetime',
        'actual_start_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'recurrence_end_date' => 'datetime',
        'recording_available_until' => 'datetime',
        'reminder_sent_at' => 'datetime',
        'is_recurring' => 'boolean',
        'is_recorded' => 'boolean',
        'auto_record' => 'boolean',
        'allow_chat' => 'boolean',
        'allow_questions' => 'boolean',
        'allow_polls' => 'boolean',
        'enable_waiting_room' => 'boolean',
        'enable_screen_share' => 'boolean',
        'enable_whiteboard' => 'boolean',
        'mute_participants_on_entry' => 'boolean',
        'recording_size_mb' => 'decimal:2',
        'attendance_rate' => 'decimal:2',
        'recurrence_settings' => 'array',
        'notification_settings' => 'array',
        'metadata' => 'array'
    ];

    /**
     * Relationships
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(LiveLessonParticipant::class);
    }

    public function resources(): HasMany
    {
        return $this->hasMany(LiveLessonResource::class);
    }

    /**
     * Scopes
     */
    public function scopeUpcoming($query)
    {
        return $query->where('scheduled_start_time', '>', now())
                    ->where('status', 'scheduled')
                    ->orderBy('scheduled_start_time');
    }

    public function scopeLive($query)
    {
        return $query->where('status', 'live');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByInstructor($query, $instructorId)
    {
        return $query->where('instructor_id', $instructorId);
    }

    public function scopeByCourse($query, $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('scheduled_start_time', Carbon::today());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('scheduled_start_time', [
            Carbon::now()->startOfWeek(),
            Carbon::now()->endOfWeek()
        ]);
    }

    /**
     * Accessors & Mutators
     */
    public function getIsStartedAttribute(): bool
    {
        return $this->actual_start_time !== null;
    }

    public function getIsEndedAttribute(): bool
    {
        return $this->actual_end_time !== null;
    }

    public function getIsLiveNowAttribute(): bool
    {
        return $this->status === 'live';
    }

    public function getCanJoinAttribute(): bool
    {
        $now = Carbon::now();
        $startTime = Carbon::parse($this->scheduled_start_time);
        
        // Can join 10 minutes before start time
        $canJoinFrom = $startTime->subMinutes(10);
        
        return $now->gte($canJoinFrom) && 
               $this->status !== 'cancelled' && 
               $this->status !== 'completed' &&
               $this->current_participants < $this->max_participants;
    }

    public function getIsFull Attribute(): bool
    {
        return $this->current_participants >= $this->max_participants;
    }

    public function getActualDurationMinutesAttribute(): ?int
    {
        if (!$this->actual_start_time || !$this->actual_end_time) {
            return null;
        }

        return Carbon::parse($this->actual_start_time)
            ->diffInMinutes(Carbon::parse($this->actual_end_time));
    }

    /**
     * Helper Methods
     */
    public function start(): bool
    {
        if ($this->status !== 'scheduled') {
            return false;
        }

        $this->update([
            'status' => 'live',
            'actual_start_time' => now()
        ]);

        return true;
    }

    public function end(): bool
    {
        if ($this->status !== 'live') {
            return false;
        }

        $this->update([
            'status' => 'completed',
            'actual_end_time' => now()
        ]);

        // Calculate attendance rate
        if ($this->total_registered > 0) {
            $this->update([
                'attendance_rate' => ($this->total_attended / $this->total_registered) * 100
            ]);
        }

        return true;
    }

    public function cancel(string $reason = null): bool
    {
        if ($this->status === 'cancelled' || $this->status === 'completed') {
            return false;
        }

        $this->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason
        ]);

        return true;
    }

    public function incrementParticipants(): void
    {
        $this->increment('current_participants');
    }

    public function decrementParticipants(): void
    {
        if ($this->current_participants > 0) {
            $this->decrement('current_participants');
        }
    }

    public function isInstructor(User $user): bool
    {
        return $this->instructor_id === $user->id;
    }

    public function isParticipant(User $user): bool
    {
        return $this->participants()->where('user_id', $user->id)->exists();
    }

    public function getTimeUntilStart(): string
    {
        if ($this->status === 'live') {
            return 'Live Now';
        }

        if ($this->status === 'completed') {
            return 'Completed';
        }

        if ($this->status === 'cancelled') {
            return 'Cancelled';
        }

        return Carbon::parse($this->scheduled_start_time)->diffForHumans();
    }
}

