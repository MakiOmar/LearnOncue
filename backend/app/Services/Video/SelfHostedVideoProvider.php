<?php

namespace App\Services\Video;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $assetId = Str::uuid()->toString();
        $path = 'lesson-videos/'.$lesson->id.'/'.$assetId.'.'.$file->getClientOriginalExtension();
        Storage::disk('lesson_videos')->put($path, file_get_contents($file->getRealPath()));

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

    public function playback(Lesson $lesson): array
    {
        return [
            'provider' => $this->name(),
            'url' => $this->signer->url($lesson->id, (string) $lesson->video_asset_id),
            'expires_in' => 120,
        ];
    }
}
