<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HomepageSection extends Model
{
    protected $fillable = [
        'key',
        'type',
        'sort_order',
        'is_visible',
        'config',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_visible' => 'boolean',
        'config' => 'array',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(HomepageSectionTranslation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(HomepageItem::class)->orderBy('sort_order');
    }
}