<?php

namespace App\Services;

use App\Models\Lesson;
use App\Models\PlaybackLock;
use App\Models\User;
use App\Support\RoleHelper;

class PlaybackLockService
{
    public const TTL_SECONDS = 120;

    public function start(User $user, Lesson $lesson, string $sessionId, bool $takeover = false): array
    {
        if (! RoleHelper::isStudent($user)) {
            return ['ok' => true, 'playback_session_id' => $sessionId];
        }

        $lock = PlaybackLock::query()->where('user_id', $user->id)->first();
        $stale = ! $lock || $lock->heartbeat_at->lt(now()->subSeconds(self::TTL_SECONDS));

        if ($lock && ! $stale && $lock->playback_session_id !== $sessionId && ! $takeover) {
            return [
                'ok' => false,
                'message' => api_message('playback_is_already_active_on_another_device'),
            ];
        }

        PlaybackLock::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'playback_session_id' => $sessionId,
                'lesson_id' => $lesson->id,
                'heartbeat_at' => now(),
            ]
        );

        return ['ok' => true, 'playback_session_id' => $sessionId];
    }

    public function heartbeat(User $user, string $sessionId): bool
    {
        if (! RoleHelper::isStudent($user)) {
            return true;
        }

        $lock = PlaybackLock::query()->where('user_id', $user->id)->first();
        if (! $lock || $lock->playback_session_id !== $sessionId) {
            return false;
        }

        $lock->update(['heartbeat_at' => now()]);

        return true;
    }
}
