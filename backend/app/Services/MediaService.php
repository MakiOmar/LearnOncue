<?php

namespace App\Services;

use App\Http\Middleware\SetValidationLocale;
use App\Jobs\ProcessMediaImageJob;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Support\SvgSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class MediaService
{
    // Image size configurations (WordPress-style)
    private array $imageSizes = [
        'thumbnail' => ['width' => 150, 'height' => 150, 'crop' => true],
        'medium' => ['width' => 300, 'height' => 300, 'crop' => false],
        'medium_large' => ['width' => 768, 'height' => 0, 'crop' => false],
        'large' => ['width' => 1024, 'height' => 1024, 'crop' => false],
        'full' => ['width' => 0, 'height' => 0, 'crop' => false]
    ];

    /**
     * Upload and process media file
     */
    public function upload(UploadedFile $file, array $data = []): Media
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $this->validateType($file, $extension);
        $svg = null;
        if ($mimeType === 'image/svg+xml') {
            try {
                $svg = SvgSanitizer::sanitize((string) file_get_contents($file->getRealPath()));
            } catch (\InvalidArgumentException) {
                throw new \InvalidArgumentException(SetValidationLocale::message('media_invalid_svg'));
            }
        }

        // Generate unique filename
        $originalName = $file->getClientOriginalName();
        $filename = $this->generateUniqueFilename($originalName, $extension);
        
        // Organize by year/month (WordPress-style)
        $path = $this->getUploadPath();

        // Ensure target directory exists before storing
        if (!Storage::disk('public')->exists($path)) {
            Storage::disk('public')->makeDirectory($path);
        }
        
        // Store original file
        if ($svg !== null) {
            $filePath = Storage::disk('public')->put($path.'/'.$filename, $svg) ? $path.'/'.$filename : false;
        } else {
            $filePath = $file->storeAs($path, $filename, 'public');
        }

        if ($filePath === false) {
            throw new \RuntimeException(api_message('failed_to_store_uploaded_file_on_public_disk'));
        }

        $storedFullPath = Storage::disk('public')->path($filePath);
        if (!file_exists($storedFullPath)) {
            throw new \RuntimeException(api_message('uploaded_file_was_not_found_after_storage_write'));
        }

        // Get file info
        $type = Media::getTypeFromMime($mimeType);
        $fileSize = $svg !== null ? strlen($svg) : $file->getSize();
        
        // Create media record
        $media = new Media([
            'title' => $data['title'] ?? pathinfo($originalName, PATHINFO_FILENAME),
            'filename' => $filename,
            'original_filename' => $originalName,
            'file_path' => $filePath,
            'disk' => 'public',
            'mime_type' => $mimeType,
            'type' => $type,
            'file_size' => $fileSize,
            'alt_text' => $data['alt_text'] ?? null,
            'caption' => $data['caption'] ?? null,
            'description' => $data['description'] ?? null,
            'folder_id' => $data['folder_id'] ?? null,
            'uploaded_by' => $data['uploaded_by'] ?? auth()->id()
        ]);

        if ($type === 'video') {
            $this->processVideo($media, $filePath);
        }

        $media->save();

        // Update folder media count
        if ($media->folder_id) {
            $media->folder->updateMediaCount();
        }

        if ($type === 'image' && $svg === null) {
            return $this->queueOrProcessImage($media);
        }

        return $media;
    }

    /**
     * Resize a stored raster image inline or on the queue. Sync queues finish before return.
     */
    public function queueOrProcessImage(Media $media): Media
    {
        if ($media->type !== 'image' || $media->mime_type === 'image/svg+xml') {
            return $media;
        }

        if (! config('media.queue_image_processing', true)) {
            $this->processStoredImage($media);

            return $media->fresh() ?? $media;
        }

        ProcessMediaImageJob::dispatch($media->id);

        return $media->fresh() ?? $media;
    }

    /**
     * Fill dimensions, resized copies, and EXIF for a stored raster image.
     */
    public function processStoredImage(Media $media): void
    {
        if ($media->type !== 'image' || $media->mime_type === 'image/svg+xml') {
            return;
        }

        $disk = $media->disk ?: 'public';
        if (! $media->file_path || ! Storage::disk($disk)->exists($media->file_path)) {
            return;
        }

        $this->processImage($media, $media->file_path);
        $media->save();
    }

    /**
     * Process image: get dimensions, generate sizes
     */
    private function processImage(Media $media, string $filePath): void
    {
        try {
            $fullPath = Storage::disk('public')->path($filePath);
            
            // Create ImageManager with GD driver
            $manager = new ImageManager(new Driver());
            $image = $manager->read($fullPath);
            
            // Get original dimensions
            $media->width = $image->width();
            $media->height = $image->height();
            
            // Generate different sizes
            $sizes = [];
            foreach ($this->imageSizes as $sizeName => $sizeConfig) {
                if ($sizeName === 'full') {
                    $sizes[$sizeName] = $filePath;
                    continue;
                }
                
                $resizedPath = $this->generateImageSize($image, $filePath, $sizeName, $sizeConfig);
                if ($resizedPath) {
                    $sizes[$sizeName] = $resizedPath;
                }
            }
            
            $media->sizes = $sizes;
            
            // Generate thumbnail
            if (isset($sizes['thumbnail'])) {
                $media->thumbnail_path = $sizes['thumbnail'];
            }
            
            // Extract EXIF data
            $media->metadata = $this->extractImageMetadata($fullPath);
            
        } catch (\Exception $e) {
            \Log::error('Error processing image: ' . $e->getMessage());
        }
    }

    /**
     * Generate image size
     */
    private function generateImageSize($image, string $originalPath, string $sizeName, array $config): ?string
    {
        try {
            $width = $config['width'];
            $height = $config['height'];
            $crop = $config['crop'];
            
            // Skip if both dimensions are 0
            if ($width === 0 && $height === 0) {
                return $originalPath;
            }
            
            // Clone image for resizing
            $manager = new ImageManager(new Driver());
            $fullPath = Storage::disk('public')->path($originalPath);
            $resized = $manager->read($fullPath);
            
            if ($crop && $width > 0 && $height > 0) {
                // Crop to exact dimensions (cover mode in v3)
                $resized->cover($width, $height);
            } else {
                // Resize maintaining aspect ratio (scale in v3)
                if ($width > 0 && $height > 0) {
                    $resized->scale($width, $height);
                } elseif ($width > 0) {
                    $resized->scaleDown(width: $width);
                } elseif ($height > 0) {
                    $resized->scaleDown(height: $height);
                }
            }
            
            // Generate filename for this size
            $pathInfo = pathinfo($originalPath);
            $dirname = $pathInfo['dirname'];
            $filename = $pathInfo['filename'];
            $extension = $pathInfo['extension'];
            
            $sizedFilename = "{$filename}-{$sizeName}.{$extension}";
            $sizedPath = "{$dirname}/{$sizedFilename}";
            
            // Save resized image
            $resized->save(Storage::disk('public')->path($sizedPath));
            
            return $sizedPath;
            
        } catch (\Exception $e) {
            \Log::error("Error generating {$sizeName} size: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Process video: get dimensions, duration, generate thumbnail
     */
    private function processVideo(Media $media, string $filePath): void
    {
        try {
            // This would require FFmpeg or similar video processing library
            // For now, just set basic info
            $media->thumbnail_path = $this->generateVideoThumbnail($filePath);
        } catch (\Exception $e) {
            \Log::error('Error processing video: ' . $e->getMessage());
        }
    }

    /**
     * Generate video thumbnail
     */
    private function generateVideoThumbnail(string $videoPath): ?string
    {
        // This would use FFmpeg to extract a frame
        // Placeholder for now
        return null;
    }

    /**
     * Extract image metadata (EXIF)
     */
    private function extractImageMetadata(string $filePath): array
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

    /**
     * Generate unique filename with proper sanitization
     */
    private function generateUniqueFilename(string $originalName, string $extension): string
    {
        // Get filename without extension
        $name = pathinfo($originalName, PATHINFO_FILENAME);
        
        // Sanitize filename (WordPress-style)
        $name = $this->sanitizeFilename($name);
        
        // Sanitize extension
        $extension = strtolower($extension);
        $extension = preg_replace('/[^a-z0-9]/', '', $extension);
        
        // Build filename
        $filename = $name . '.' . $extension;
        $path = $this->getUploadPath();
        
        // Check if file exists and add counter if needed
        $counter = 1;
        while (Storage::disk('public')->exists($path . '/' . $filename)) {
            $filename = $name . '-' . $counter . '.' . $extension;
            $counter++;
        }
        
        return $filename;
    }

    /**
     * Sanitize filename (remove spaces, special characters)
     * WordPress-style sanitization
     */
    private function sanitizeFilename(string $filename): string
    {
        // Remove file extension if present
        $filename = pathinfo($filename, PATHINFO_FILENAME);
        
        // Convert to lowercase
        $filename = mb_strtolower($filename, 'UTF-8');
        
        // Replace spaces and underscores with hyphens
        $filename = str_replace(['_', ' '], '-', $filename);
        
        // Remove special characters, keep only alphanumeric, hyphens, and dots
        $filename = preg_replace('/[^a-z0-9\-.]/', '', $filename);
        
        // Remove multiple consecutive hyphens
        $filename = preg_replace('/-+/', '-', $filename);
        
        // Remove leading/trailing hyphens
        $filename = trim($filename, '-');
        
        // If filename is empty after sanitization, generate random name
        if (empty($filename)) {
            $filename = 'file-' . Str::random(8);
        }
        
        // Limit length (max 200 characters)
        if (strlen($filename) > 200) {
            $filename = substr($filename, 0, 200);
            $filename = rtrim($filename, '-');
        }
        
        return $filename;
    }

    /**
     * Get upload path (WordPress-style: uploads/YYYY/MM/)
     */
    private function getUploadPath(): string
    {
        return 'uploads/' . date('Y') . '/' . date('m');
    }

    /**
     * Create folder
     */
    public function createFolder(array $data): MediaFolder
    {
        $folder = MediaFolder::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'order' => $data['order'] ?? 0,
            'created_by' => $data['created_by'] ?? auth()->id(),
        ]);

        return $folder;
    }

    /**
     * Move media to folder
     */
    public function moveToFolder(Media $media, ?int $folderId): bool
    {
        $this->moveManyToFolder(collect([$media]), $folderId);

        return true;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Media>  $media
     */
    public function moveManyToFolder($media, ?int $folderId): int
    {
        $ids = $media->pluck('id')->all();
        if ($ids === []) {
            return 0;
        }

        $folderIds = $media->pluck('folder_id')->filter()->unique()->values();
        Media::whereIn('id', $ids)->update(['folder_id' => $folderId]);

        if ($folderId) {
            $folderIds->push($folderId);
        }

        MediaFolder::whereIn('id', $folderIds->unique()->all())
            ->get()
            ->each(fn (MediaFolder $folder) => $folder->updateMediaCount());

        return count($ids);
    }

    /**
     * Delete media
     */
    public function deleteMedia(Media $media): bool
    {
        $folderId = $media->folder_id;
        
        // Delete the media (model handles file deletion)
        $media->delete();
        
        // Update folder count
        if ($folderId) {
            MediaFolder::find($folderId)?->updateMediaCount();
        }
        
        return true;
    }

    /**
     * Bulk delete media
     */
    public function bulkDelete(array $mediaIds): int
    {
        $deleted = 0;
        foreach ($mediaIds as $id) {
            $media = Media::find($id);
            if ($media) {
                $this->deleteMedia($media);
                $deleted++;
            }
        }
        
        return $deleted;
    }

    /**
     * Attach media to model
     */
    public function attachToModel(Media $media, Model $model, string $fieldName = null, int $order = 0): void
    {
        MediaUsage::create([
            'media_id' => $media->id,
            'usable_type' => get_class($model),
            'usable_id' => $model->id,
            'field_name' => $fieldName,
            'order' => $order
        ]);

        $media->incrementUsage();
    }

    /**
     * Detach media from model
     */
    public function detachFromModel(Media $media, Model $model, ?string $fieldName = null): void
    {
        $query = MediaUsage::where('media_id', $media->id)
                          ->where('usable_type', get_class($model))
                          ->where('usable_id', $model->id);
        
        if ($fieldName) {
            $query->where('field_name', $fieldName);
        }
        
        $query->delete();
        
        // Decrement usage
        if ($media->usage_count > 0) {
            $media->decrement('usage_count');
        }
    }

    /**
     * Get allowed mime types
     */
    public function getAllowedMimeTypes(): array
    {
        return array_values(array_unique(array_merge(...array_values($this->allowedExtensions()))));
    }

    private function validateType(UploadedFile $file, string $extension): string
    {
        $allowed = $this->allowedExtensions()[$extension] ?? [];
        $detected = $file->getMimeType() ?: '';
        if (! in_array($detected, $allowed, true)) {
            throw new \InvalidArgumentException(SetValidationLocale::message('media_type_not_allowed'));
        }

        // Store the canonical type for the extension when detection returns a generic container type.
        return $allowed[0];
    }

    private function allowedExtensions(): array
    {
        $ole = ['application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage'];

        return [
            'jpg' => ['image/jpeg', 'image/jpg'],
            'jpeg' => ['image/jpeg', 'image/jpg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'svg' => ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain'],
            'mp4' => ['video/mp4', 'application/mp4'],
            'mpeg' => ['video/mpeg'],
            'mpg' => ['video/mpeg'],
            'mov' => ['video/quicktime'],
            'avi' => ['video/x-msvideo', 'video/avi', 'video/msvideo'],
            'webm' => ['video/webm'],
            'mkv' => ['video/x-matroska', 'video/webm'],
            'mp3' => ['audio/mpeg', 'audio/mp3'],
            'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave'],
            'ogg' => ['audio/ogg', 'application/ogg'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword', ...$ole],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xls' => ['application/vnd.ms-excel', ...$ole],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'ppt' => ['application/vnd.ms-powerpoint', ...$ole],
            'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
            'txt' => ['text/plain'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
            'rar' => ['application/x-rar-compressed', 'application/vnd.rar', 'application/x-rar'],
            '7z' => ['application/x-7z-compressed'],
        ];
    }

    /**
     * Get max file size (in bytes)
     */
    public function getMaxFileSize(): int
    {
        return config('media.max_file_size', 100 * 1024 * 1024); // 100MB default
    }
}

