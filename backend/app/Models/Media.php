<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Media extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'media';

    /**
     * Boot method to handle file deletion
     */
    protected static function boot()
    {
        parent::boot();

        // Delete files when model is soft deleted
        static::deleting(function ($media) {
            // Delete all file sizes
            if ($media->sizes) {
                foreach ($media->sizes as $size => $path) {
                    if (Storage::disk($media->disk)->exists($path)) {
                        Storage::disk($media->disk)->delete($path);
                    }
                }
            }

            // Delete main file
            if (Storage::disk($media->disk)->exists($media->file_path)) {
                Storage::disk($media->disk)->delete($media->file_path);
            }

            // Delete thumbnail if separate
            if ($media->thumbnail_path && Storage::disk($media->disk)->exists($media->thumbnail_path)) {
                Storage::disk($media->disk)->delete($media->thumbnail_path);
            }
        });
    }

    protected $fillable = [
        'title',
        'filename',
        'original_filename',
        'file_path',
        'disk',
        'mime_type',
        'type',
        'file_size',
        'alt_text',
        'caption',
        'description',
        'width',
        'height',
        'duration',
        'thumbnail_path',
        'folder_id',
        'uploaded_by',
        'sizes',
        'metadata',
        'usage_count',
        'last_used_at'
    ];

    protected $casts = [
        'file_size' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'duration' => 'integer',
        'usage_count' => 'integer',
        'sizes' => 'array',
        'metadata' => 'array',
        'last_used_at' => 'datetime'
    ];

    protected $appends = ['url', 'file_size_human'];

    /**
     * Relationships
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(MediaTag::class, 'media_tag_pivot', 'media_id', 'media_tag_id')
                    ->withTimestamps();
    }

    public function usage(): HasMany
    {
        return $this->hasMany(MediaUsage::class);
    }

    /**
     * Scopes
     */
    public function scopeImages($query)
    {
        return $query->where('type', 'image');
    }

    public function scopeVideos($query)
    {
        return $query->where('type', 'video');
    }

    public function scopeAudios($query)
    {
        return $query->where('type', 'audio');
    }

    public function scopeDocuments($query)
    {
        return $query->where('type', 'document');
    }

    public function scopeByFolder($query, $folderId)
    {
        return $query->where('folder_id', $folderId);
    }

    public function scopeRecentlyUploaded($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function scopeSearch($query, $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('alt_text', 'like', "%{$term}%")
              ->orWhere('caption', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%")
              ->orWhere('original_filename', 'like', "%{$term}%");
        });
    }

    /**
     * Accessors
     */
    public function getUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->file_path);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->thumbnail_path) {
            return Storage::disk($this->disk)->url($this->thumbnail_path);
        }

        // For images, use thumbnail size if available
        if ($this->type === 'image' && isset($this->sizes['thumbnail'])) {
            return Storage::disk($this->disk)->url($this->sizes['thumbnail']);
        }

        return $this->url;
    }

    public function getMediumUrlAttribute(): ?string
    {
        if ($this->type === 'image' && isset($this->sizes['medium'])) {
            return Storage::disk($this->disk)->url($this->sizes['medium']);
        }

        return $this->url;
    }

    public function getLargeUrlAttribute(): ?string
    {
        if ($this->type === 'image' && isset($this->sizes['large'])) {
            return Storage::disk($this->disk)->url($this->sizes['large']);
        }

        return $this->url;
    }

    public function getFileSizeHumanAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getIsImageAttribute(): bool
    {
        return $this->type === 'image';
    }

    public function getIsVideoAttribute(): bool
    {
        return $this->type === 'video';
    }

    public function getIsAudioAttribute(): bool
    {
        return $this->type === 'audio';
    }

    public function getIsDocumentAttribute(): bool
    {
        return $this->type === 'document';
    }

    public function getDimensionsAttribute(): ?string
    {
        if ($this->width && $this->height) {
            return "{$this->width} × {$this->height}";
        }

        return null;
    }

    /**
     * Helper Methods
     */
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
        $this->update(['last_used_at' => now()]);
    }

    public function delete(): ?bool
    {
        // Delete physical file
        if (Storage::disk($this->disk)->exists($this->file_path)) {
            Storage::disk($this->disk)->delete($this->file_path);
        }

        // Delete thumbnail
        if ($this->thumbnail_path && Storage::disk($this->disk)->exists($this->thumbnail_path)) {
            Storage::disk($this->disk)->delete($this->thumbnail_path);
        }

        // Delete all generated sizes
        if ($this->sizes) {
            foreach ($this->sizes as $size => $path) {
                if (Storage::disk($this->disk)->exists($path)) {
                    Storage::disk($this->disk)->delete($path);
                }
            }
        }

        return parent::delete();
    }

    /**
     * Get media type from mime type
     */
    public static function getTypeFromMime(string $mimeType): string
    {
        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mimeType, 'video/')) {
            return 'video';
        }

        if (str_starts_with($mimeType, 'audio/')) {
            return 'audio';
        }

        $documentMimes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain'
        ];

        if (in_array($mimeType, $documentMimes)) {
            return 'document';
        }

        $archiveMimes = ['application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed'];
        if (in_array($mimeType, $archiveMimes)) {
            return 'archive';
        }

        return 'other';
    }
}

