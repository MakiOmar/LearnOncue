<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Services\LessonAccessService;
use App\Services\PlaybackLockService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PlaybackLockController extends Controller
{
    use ApiResponse;

    public function start(Request $request, Lesson $lesson, LessonAccessService $access, PlaybackLockService $locks)
    {
        if (! $access->canReadLesson($request->user(), $lesson)) {
            return $this->errorResponse('User does not have access to this lesson', 403);
        }

        $validated = $request->validate([
            'playback_session_id' => 'nullable|string|max:64',
            'takeover' => 'sometimes|boolean',
        ]);

        $sessionId = $validated['playback_session_id'] ?? Str::uuid()->toString();
        $result = $locks->start($request->user(), $lesson, $sessionId, $request->boolean('takeover'));
        if (! $result['ok']) {
            return $this->errorResponse($result['message'], 409);
        }

        return $this->successResponse($result, 'Playback started');
    }

    public function heartbeat(Request $request, PlaybackLockService $locks)
    {
        $validated = $request->validate([
            'playback_session_id' => 'required|string|max:64',
        ]);

        if (! $locks->heartbeat($request->user(), $validated['playback_session_id'])) {
            return $this->errorResponse('Playback session was replaced', 409);
        }

        return $this->successResponse(null, 'Playback heartbeat accepted');
    }
}
