<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MediaFolder extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'parent_id',
        'description',
        'media_count',
        'order',
        'created_by',
    ];

    protected $casts = [
        'media_count' => 'integer',
        'order' => 'integer'
    ];

    /**
     * Relationships
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MediaFolder::class, 'parent_id')->orderBy('order');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'folder_id');
    }

    /**
     * Scopes
     */
    public function scopeRootFolders($query)
    {
        return $query->whereNull('parent_id')->orderBy('order');
    }

    /**
     * Helper Methods
     */
    public function getFullPath(): string
    {
        $path = [$this->name];
        $current = $this;

        while ($current->parent) {
            $current = $current->parent;
            array_unshift($path, $current->name);
        }

        return implode(' / ', $path);
    }

    public function updateMediaCount(): void
    {
        $this->update([
            'media_count' => $this->media()->count()
        ]);
    }
}

