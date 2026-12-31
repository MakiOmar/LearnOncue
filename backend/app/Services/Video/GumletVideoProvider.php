<?php

namespace App\Services\Video;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class GumletVideoProvider implements VideoProviderInterface
{
    public function __construct(private GumletClientInterface $client)
    {
    }

    public function name(): string
    {
        return 'gumlet';
    }

    public function startUpload(User $user, Lesson $lesson, array $payload = []): array
    {
        $created = $this->client->createUpload([
            'title' => $lesson->title,
            'lesson_id' => $lesson->id,
        ]);

        $assetId = (string) ($created['asset_id'] ?? $created['id'] ?? '');
        if ($assetId === '') {
            throw new RuntimeException(api_message('gumlet_did_not_return_an_asset_id'));
        }

        $lesson->update([
            'video_provider' => $this->name(),
            'video_asset_id' => $assetId,
        ]);

        return [
            'provider' => $this->name(),
            'asset_id' => $assetId,
            'upload_url' => $created['upload_url'] ?? null,
        ];
    }

    public function storeSelfHosted(Lesson $lesson, UploadedFile $file): array
    {
        throw new RuntimeException(api_message('gumlet_uploads_go_directly_to_gumlet'));
    }

    public function playback(Lesson $lesson): array
    {
        return [
            'provider' => $this->name(),
            'url' => $this->client->signedPlaybackUrl((string) $lesson->video_asset_id),
            'expires_in' => 120,
        ];
    }
}
