<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LayoutVariant extends Model
{
    protected $fillable = [
        'layout_region_id',
        'name',
        'is_active',
        'sort_order',
        'style',
        'config',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'style' => 'array',
        'config' => 'array',
    ];

    public function region(): BelongsTo
    {
        return $this->belongsTo(LayoutRegion::class, 'layout_region_id');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LayoutVariantTranslation::class);
    }
}