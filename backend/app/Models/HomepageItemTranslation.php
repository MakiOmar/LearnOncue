<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomepageItemTranslation extends Model
{
    protected $fillable = [
        'homepage_item_id',
        'locale',
        'title',
        'subtitle',
        'description',
        'label',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(HomepageItem::class, 'homepage_item_id');
    }
}