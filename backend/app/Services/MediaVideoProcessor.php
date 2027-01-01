<?php

namespace App\Services;

use App\Models\Media;

class MediaVideoProcessor
{
    public function process(Media $media, string $filePath): void
    {
        try {
            $media->thumbnail_path = $this->generateThumbnail($filePath);
        } catch (\Exception $e) {
            \Log::error('Error processing video: '.$e->getMessage());
        }
    }

    private function generateThumbnail(string $videoPath): ?string
    {
        return null;
    }
}
