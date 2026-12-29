<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HomepageItem extends Model
{
    protected $fillable = [
        'homepage_section_id',
        'sort_order',
        'is_visible',
        'image_url',
        'link_url',
        'icon',
        'config',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_visible' => 'boolean',
        'config' => 'array',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(HomepageSection::class, 'homepage_section_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(HomepageItemTranslation::class);
    }
}