<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class MediaImageProcessor
{
    private array $imageSizes = [
        'thumbnail' => ['width' => 150, 'height' => 150, 'crop' => true],
        'medium' => ['width' => 300, 'height' => 300, 'crop' => false],
        'medium_large' => ['width' => 768, 'height' => 0, 'crop' => false],
        'large' => ['width' => 1024, 'height' => 1024, 'crop' => false],
        'full' => ['width' => 0, 'height' => 0, 'crop' => false],
    ];

    public function processStored(Media $media): void
    {
        if ($media->type !== 'image' || $media->mime_type === 'image/svg+xml') {
            return;
        }

        $disk = $media->disk ?: 'public';
        if (! $media->file_path || ! Storage::disk($disk)->exists($media->file_path)) {
            return;
        }

        $this->process($media, $media->file_path);
        $media->save();
    }

    private function process(Media $media, string $filePath): void
    {
        try {
            $fullPath = Storage::disk('public')->path($filePath);

            $manager = new ImageManager(new Driver());
            $image = $manager->read($fullPath);

            $media->width = $image->width();
            $media->height = $image->height();

            $sizes = [];
            foreach ($this->imageSizes as $sizeName => $sizeConfig) {
                if ($sizeName === 'full') {
                    $sizes[$sizeName] = $filePath;
                    continue;
                }

                $resizedPath = $this->generateSize($filePath, $sizeName, $sizeConfig);
                if ($resizedPath) {
                    $sizes[$sizeName] = $resizedPath;
                }
            }

            $media->sizes = $sizes;

            if (isset($sizes['thumbnail'])) {
                $media->thumbnail_path = $sizes['thumbnail'];
            }

            $media->metadata = $this->extractMetadata($fullPath);
        } catch (\Exception $e) {
            \Log::error('Error processing image: '.$e->getMessage());
        }
    }

    private function generateSize(string $originalPath, string $sizeName, array $config): ?string
    {
        try {
            $width = $config['width'];
            $height = $config['height'];
            $crop = $config['crop'];

            if ($width === 0 && $height === 0) {
                return $originalPath;
            }

            $manager = new ImageManager(new Driver());
            $fullPath = Storage::disk('public')->path($originalPath);
            $resized = $manager->read($fullPath);

            if ($crop && $width > 0 && $height > 0) {
                $resized->cover($width, $height);
            } else {
                if ($width > 0 && $height > 0) {
                    $resized->scale($width, $height);
                } elseif ($width > 0) {
                    $resized->scaleDown(width: $width);
                } elseif ($height > 0) {
                    $resized->scaleDown(height: $height);
                }
            }

            $pathInfo = pathinfo($originalPath);
            $dirname = $pathInfo['dirname'];
            $filename = $pathInfo['filename'];
            $extension = $pathInfo['extension'];

            $sizedFilename = "{$filename}-{$sizeName}.{$extension}";
            $sizedPath = "{$dirname}/{$sizedFilename}";

            $resized->save(Storage::disk('public')->path($sizedPath));

            return $sizedPath;
        } catch (\Exception $e) {
            \Log::error("Error generating {$sizeName} size: ".$e->getMessage());

            return null;
        }
    }

    private function extractMetadata(string $filePath): array
    {
        $metadata = [];

        try {
            if (function_exists('exif_read_data')) {
                $exif = @exif_read_data($filePath);
                if ($exif) {
                    $metadata['camera'] = $exif['Model'] ?? null;
                    $metadata['date_taken'] = $exif['DateTime'] ?? null;
                    $metadata['iso'] = $exif['ISOSpeedRatings'] ?? null;
                    $metadata['aperture'] = $exif['COMPUTED']['ApertureFNumber'] ?? null;
                    $metadata['shutter_speed'] = $exif['ExposureTime'] ?? null;
                }
            }
        } catch (\Exception $e) {
            // EXIF data not available or error reading
        }

        return $metadata;
    }
}
