<?php

namespace App\Services;

use App\Http\Middleware\SetValidationLocale;
use App\Jobs\ProcessMediaImageJob;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\MediaUsage;
use App\Support\SvgSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    public function __construct(
        private MediaImageProcessor $images,
        private MediaVideoProcessor $videos,
    ) {
    }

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

        $originalName = $file->getClientOriginalName();
        $filename = $this->generateUniqueFilename($originalName, $extension);

        $path = $this->getUploadPath();

        if (! Storage::disk('public')->exists($path)) {
            Storage::disk('public')->makeDirectory($path);
        }

        if ($svg !== null) {
            $filePath = Storage::disk('public')->put($path.'/'.$filename, $svg) ? $path.'/'.$filename : false;
        } else {
            $filePath = $file->storeAs($path, $filename, 'public');
        }

        if ($filePath === false) {
            throw new \RuntimeException(api_message('failed_to_store_uploaded_file_on_public_disk'));
        }

        $storedFullPath = Storage::disk('public')->path($filePath);
        if (! file_exists($storedFullPath)) {
            throw new \RuntimeException(api_message('uploaded_file_was_not_found_after_storage_write'));
        }

        $type = Media::getTypeFromMime($mimeType);
        $fileSize = $svg !== null ? strlen($svg) : $file->getSize();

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
            'uploaded_by' => $data['uploaded_by'] ?? auth()->id(),
        ]);

        if ($type === 'video') {
            $this->videos->process($media, $filePath);
        }

        $media->save();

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
        $this->images->processStored($media);
    }

    private function generateUniqueFilename(string $originalName, string $extension): string
    {
        $name = pathinfo($originalName, PATHINFO_FILENAME);
        $name = $this->sanitizeFilename($name);

        $extension = strtolower($extension);
        $extension = preg_replace('/[^a-z0-9]/', '', $extension);

        $filename = $name.'.'.$extension;
        $path = $this->getUploadPath();

        $counter = 1;
        while (Storage::disk('public')->exists($path.'/'.$filename)) {
            $filename = $name.'-'.$counter.'.'.$extension;
            $counter++;
        }

        return $filename;
    }

    private function sanitizeFilename(string $filename): string
    {
        $filename = pathinfo($filename, PATHINFO_FILENAME);
        $filename = mb_strtolower($filename, 'UTF-8');
        $filename = str_replace(['_', ' '], '-', $filename);
        $filename = preg_replace('/[^a-z0-9\-.]/', '', $filename);
        $filename = preg_replace('/-+/', '-', $filename);
        $filename = trim($filename, '-');

        if (empty($filename)) {
            $filename = 'file-'.Str::random(8);
        }

        if (strlen($filename) > 200) {
            $filename = substr($filename, 0, 200);
            $filename = rtrim($filename, '-');
        }

        return $filename;
    }

    private function getUploadPath(): string
    {
        return 'uploads/'.date('Y').'/'.date('m');
    }

    public function createFolder(array $data): MediaFolder
    {
        return MediaFolder::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'parent_id' => $data['parent_id'] ?? null,
            'description' => $data['description'] ?? null,
            'order' => $data['order'] ?? 0,
            'created_by' => $data['created_by'] ?? auth()->id(),
        ]);
    }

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

    public function deleteMedia(Media $media): bool
    {
        $folderId = $media->folder_id;

        $media->delete();

        if ($folderId) {
            MediaFolder::find($folderId)?->updateMediaCount();
        }

        return true;
    }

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

    public function attachToModel(Media $media, Model $model, string $fieldName = null, int $order = 0): void
    {
        MediaUsage::create([
            'media_id' => $media->id,
            'usable_type' => get_class($model),
            'usable_id' => $model->id,
            'field_name' => $fieldName,
            'order' => $order,
        ]);

        $media->incrementUsage();
    }

    public function detachFromModel(Media $media, Model $model, ?string $fieldName = null): void
    {
        $query = MediaUsage::where('media_id', $media->id)
            ->where('usable_type', get_class($model))
            ->where('usable_id', $model->id);

        if ($fieldName) {
            $query->where('field_name', $fieldName);
        }

        $query->delete();

        if ($media->usage_count > 0) {
            $media->decrement('usage_count');
        }
    }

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

    public function getMaxFileSize(): int
    {
        return config('media.max_file_size', 100 * 1024 * 1024);
    }
}
