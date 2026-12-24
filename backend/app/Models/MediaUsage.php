<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class MediaUsage extends Model
{
    use HasFactory;

    protected $table = 'media_usage';

    protected $fillable = [
        'media_id',
        'usable_type',
        'usable_id',
        'field_name',
        'order'
    ];

    protected $casts = [
        'order' => 'integer'
    ];

    /**
     * Relationships
     */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    public function usable(): MorphTo
    {
        return $this->morphTo();
    }
}

