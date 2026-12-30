<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Services\LessonAccessService;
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
            return $this->errorResponse('Access denied', 403);
        }

        if (RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
            return $this->errorResponse('Teacher account is pending approval', 403);
        }

        try {
            $provider = $this->resolver->resolve($validated['provider']);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse($provider->startUpload($user, $lesson, $validated), 'Upload started');
    }

    public function storeSelfHosted(Request $request, Lesson $lesson)
    {
        $request->validate([
            'file' => 'required|file|extensions:mp4,webm,mov|mimetypes:video/mp4,application/mp4,video/webm,video/quicktime|max:512000',
        ]);

        $user = $request->user();
        $lesson->loadMissing('course');

        if (! $this->access->canManageCourse($user, $lesson->course)) {
            return $this->errorResponse('Access denied', 403);
        }

        if (RoleHelper::isTeacher($user) && ! $user->isApprovedTeacher()) {
            return $this->errorResponse('Teacher account is pending approval', 403);
        }

        try {
            $provider = $this->resolver->resolve('self_hosted');
            $stored = $provider->storeSelfHosted($lesson, $request->file('file'));
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse($stored, 'Video uploaded successfully', 201);
    }

    public function playback(Request $request, Lesson $lesson)
    {
        $user = $request->user('sanctum') ?? $request->user();
        if (! $this->access->canReadLesson($user, $lesson)) {
            return $this->errorResponse('User does not have access to this lesson', 403);
        }

        if ($user && \App\Support\RoleHelper::isStudent($user)) {
            $sessionId = (string) $request->query('playback_session_id', $request->header('X-Playback-Session', ''));
            if ($sessionId !== '' && ! app(\App\Services\PlaybackLockService::class)->heartbeat($user, $sessionId)) {
                return $this->errorResponse('Playback is already active on another device.', 409);
            }
        }

        if (! $lesson->video_provider || ! $lesson->video_asset_id) {
            return $this->successResponse([
                'provider' => null,
                'url' => $lesson->video_url,
                'legacy' => true,
            ], 'Legacy video URL');
        }

        try {
            $provider = $this->resolver->resolve($lesson->video_provider);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        $payload = $provider->playback($lesson);
        unset($payload['api_key'], $payload['secret']);

        return $this->successResponse($payload, 'Playback URL issued');
    }

    public function streamSelfHosted(Request $request, Lesson $lesson, string $assetId)
    {
        $expires = (int) $request->query('expires');
        $signature = (string) $request->query('signature');

        if (! $this->signer->verify($lesson->id, $assetId, $expires, $signature)) {
            return $this->errorResponse('Invalid or expired playback signature', 403);
        }

        if ($lesson->video_asset_id !== $assetId || ! $lesson->video_url) {
            return $this->errorResponse('Video not found', 404);
        }

        if (! Storage::disk('lesson_videos')->exists($lesson->video_url)) {
            return $this->errorResponse('Video not found', 404);
        }

        return Storage::disk('lesson_videos')->response($lesson->video_url);
    }
}
