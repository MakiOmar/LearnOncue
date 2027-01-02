<?php

namespace App\Services\Video;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SelfHostedVideoProvider implements VideoProviderInterface
{
    public function __construct(private SelfHostedPlaybackSigner $signer)
    {
    }

    public function name(): string
    {
        return 'self_hosted';
    }

    public function startUpload(User $user, Lesson $lesson, array $payload = []): array
    {
        return [
            'provider' => $this->name(),
            'upload_url' => url('/api/lessons/'.$lesson->id.'/video/self-hosted'),
            'method' => 'POST',
        ];
    }

    public function storeSelfHosted(Lesson $lesson, UploadedFile $file): array
    {
        $extension = $this->canonicalExtension($file);
        $assetId = Str::uuid()->toString();
        $directory = 'lesson-videos/'.$lesson->id;
        $path = $directory.'/'.$assetId.'.'.$extension;
        Storage::disk('lesson_videos')->putFileAs($directory, $file, $assetId.'.'.$extension);

        $lesson->update([
            'video_provider' => $this->name(),
            'video_asset_id' => $assetId,
            'video_url' => $path,
        ]);

        return [
            'provider' => $this->name(),
            'asset_id' => $assetId,
        ];
    }

    /**
     * Locate the stored file from the lesson and asset ids alone.
     */
    public function storedPath(int $lessonId, string $assetId): ?string
    {
        // Older uploads kept the client's extension casing, so match on the asset id only.
        foreach (Storage::disk('lesson_videos')->files('lesson-videos/'.$lessonId) as $path) {
            if (pathinfo($path, PATHINFO_FILENAME) === $assetId) {
                return $path;
            }
        }

        return null;
    }

    public function playback(Lesson $lesson): array
    {
        return [
            'provider' => $this->name(),
            'url' => $this->signer->url($lesson->id, (string) $lesson->video_asset_id),
            'expires_in' => SelfHostedPlaybackSigner::TTL_SECONDS,
        ];
    }

    private function canonicalExtension(UploadedFile $file): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $allowed = [
            'mp4' => ['video/mp4', 'application/mp4'],
            'webm' => ['video/webm'],
            'mov' => ['video/quicktime'],
        ];
        $detected = (string) $file->getMimeType();

        if (! isset($allowed[$extension]) || ! in_array($detected, $allowed[$extension], true)) {
            throw new InvalidArgumentException(api_message('video_type_is_not_allowed'));
        }

        return $extension;
    }
}
