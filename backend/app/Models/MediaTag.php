<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class MediaTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'usage_count'
    ];

    protected $casts = [
        'usage_count' => 'integer'
    ];

    /**
     * Relationships
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_tag_pivot', 'media_tag_id', 'media_id')
                    ->withTimestamps();
    }

    /**
     * Helper Methods
     */
    public function updateUsageCount(): void
    {
        $this->update([
            'usage_count' => $this->media()->count()
        ]);
    }
}

