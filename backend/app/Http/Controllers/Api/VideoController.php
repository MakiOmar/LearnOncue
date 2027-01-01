<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\User;
use App\Services\LessonAccessService;
use App\Services\PlaybackLockService;
use App\Services\Video\SelfHostedPlaybackSigner;
use App\Services\Video\VideoProviderResolver;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class VideoController extends Controller
{
    use ApiResponse;

    public function __construct(
        private LessonAccessService $access,
        private VideoProviderResolver $resolver,
        private SelfHostedPlaybackSigner $signer,
        private PlaybackLockService $locks,
    ) {
    }

    public function startUpload(Request $request, Lesson $lesson)
    {
        $validated = $request->validate([
            'provider' => 'required|in:self_hosted,gumlet',
        ]);

        $user = $request->user();
        $lesson->loadMissing('course');

        if (! $this->access->canManageCourse($user, $lesson->course)) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        if (RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
            return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
        }

        try {
            $provider = $this->resolver->resolve($validated['provider']);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse($provider->startUpload($user, $lesson, $validated), api_message('upload_started'));
    }

    public function storeSelfHosted(Request $request, Lesson $lesson)
    {
        $request->validate([
            'file' => 'required|file|extensions:mp4,webm,mov|mimetypes:video/mp4,application/mp4,video/webm,video/quicktime|max:512000',
        ]);

        $user = $request->user();
        $lesson->loadMissing('course');

        if (! $this->access->canManageCourse($user, $lesson->course)) {
            return $this->errorResponse(api_message('access_denied'), 403);
        }

        if (RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
            return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
        }

        try {
            $provider = $this->resolver->resolve('self_hosted');
            $stored = $provider->storeSelfHosted($lesson, $request->file('file'));
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse($stored, api_message('video_uploaded_successfully'), 201);
    }

    public function playback(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! $this->access->canReadLesson($user, $lesson)) {
            return $this->errorResponse(api_message('user_does_not_have_access_to_this_lesson'), 403);
        }

        $sessionId = (string) $request->query('playback_session_id', $request->header('X-Playback-Session', ''));
        if ($user && \App\Support\RoleHelper::isStudent($user)) {
            if ($sessionId === '') {
                return $this->errorResponse(api_message('playback_session_is_required'), 409);
            }
            if (! $this->locks->heartbeat($user, $sessionId)) {
                return $this->errorResponse(api_message('playback_is_already_active_on_another_device'), 409);
            }
        }

        if (! $lesson->video_provider || ! $lesson->video_asset_id) {
            return $this->successResponse([
                'provider' => null,
                'url' => $lesson->video_url,
                'legacy' => true,
            ], api_message('legacy_video_url'));
        }

        try {
            $provider = $this->resolver->resolve($lesson->video_provider);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        $payload = $provider->playback($lesson);
        unset($payload['api_key'], $payload['secret']);

        if (($payload['provider'] ?? null) === 'self_hosted' && $lesson->video_asset_id) {
            $payload['url'] = $this->signer->url(
                $lesson->id,
                (string) $lesson->video_asset_id,
                SelfHostedPlaybackSigner::TTL_SECONDS,
                (int) ($user?->id ?? 0),
                $sessionId
            );
            $payload['expires_in'] = SelfHostedPlaybackSigner::TTL_SECONDS;
        }

        return $this->successResponse($payload, api_message('playback_url_issued'));
    }

    public function streamSelfHosted(Request $request, Lesson $lesson, string $assetId)
    {
        $expires = (int) $request->query('expires');
        $signature = (string) $request->query('signature');
        $userId = (int) $request->query('uid', 0);
        $sessionId = (string) $request->query('sid', '');

        if (! $this->signer->verify($lesson->id, $assetId, $expires, $signature, $userId, $sessionId)) {
            return $this->errorResponse(api_message('invalid_or_expired_playback_signature'), 403);
        }

        if ($userId > 0 && ! \Laravel\Sanctum\PersonalAccessToken::query()
            ->where('tokenable_id', $userId)
            ->where('tokenable_type', \App\Models\User::class)
            ->exists()) {
            return $this->errorResponse(api_message('playback_session_was_replaced'), 403);
        }

        if ($userId > 0) {
            $viewer = User::query()->find($userId);
            if ($viewer && \App\Support\RoleHelper::isStudent($viewer)) {
                if ($sessionId === '') {
                    return $this->errorResponse(api_message('playback_session_is_required'), 403);
                }
                $lock = \App\Models\PlaybackLock::query()->where('user_id', $userId)->first();
                if (! $lock || $lock->playback_session_id !== $sessionId) {
                    return $this->errorResponse(api_message('playback_session_was_replaced'), 403);
                }
            }
        }

        if ($lesson->video_asset_id !== $assetId || ! $lesson->video_url) {
            return $this->errorResponse(api_message('video_not_found'), 404);
        }

        if (! Storage::disk('lesson_videos')->exists($lesson->video_url)) {
            return $this->errorResponse(api_message('video_not_found'), 404);
        }

        return Storage::disk('lesson_videos')->response($lesson->video_url);
    }
}
