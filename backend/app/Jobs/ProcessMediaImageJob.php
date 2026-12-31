<?php

namespace App\Jobs;

use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Raster image dimensions and resized copies after a media row is stored.
 */
class ProcessMediaImageJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 90;

    public function __construct(public int $mediaId)
    {
    }

    public function handle(MediaService $mediaService): void
    {
        $media = Media::query()->find($this->mediaId);
        if (! $media) {
            return;
        }

        $mediaService->processStoredImage($media);
    }
}
