<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class LiveLessonParticipant extends Model
{
    use HasFactory;

    protected $fillable = [
        'live_lesson_id',
        'user_id',
        'registration_status',
        'registered_at',
        'attended',
        'joined_at',
        'left_at',
        'duration_minutes',
        'engagement_score',
        'questions_asked',
        'chat_messages',
        'polls_answered',
        'raised_hand',
        'device_type',
        'browser',
        'ip_address',
        'connection_quality'
    ];

    protected $casts = [
        'registered_at' => 'datetime',
        'joined_at' => 'datetime',
        'left_at' => 'datetime',
        'attended' => 'boolean',
        'raised_hand' => 'boolean'
    ];

    /**
     * Relationships
     */
    public function liveLesson(): BelongsTo
    {
        return $this->belongsTo(LiveLesson::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scopes
     */
    public function scopeAttended($query)
    {
        return $query->where('attended', true);
    }

    public function scopeRegistered($query)
    {
        return $query->where('registration_status', 'registered');
    }

    /**
     * Helper Methods
     */
    public function join(): void
    {
        $this->update([
            'attended' => true,
            'joined_at' => now()
        ]);

        $this->liveLesson->incrementParticipants();
        $this->liveLesson->increment('total_attended');
    }

    public function leave(): void
    {
        $this->update([
            'left_at' => now(),
            'duration_minutes' => $this->calculateDuration()
        ]);

        $this->liveLesson->decrementParticipants();
    }

    private function calculateDuration(): int
    {
        if (!$this->joined_at) {
            return 0;
        }

        return Carbon::parse($this->joined_at)->diffInMinutes(now());
    }

    public function cancelRegistration(): void
    {
        $this->update(['registration_status' => 'cancelled']);
        $this->liveLesson->decrement('total_registered');
    }
}

