<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaybackLock extends Model
{
    protected $fillable = [
        'user_id',
        'playback_session_id',
        'lesson_id',
        'heartbeat_at',
    ];

    protected $casts = [
        'heartbeat_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
