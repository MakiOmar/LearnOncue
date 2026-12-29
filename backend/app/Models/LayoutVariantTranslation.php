<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LayoutVariantTranslation extends Model
{
    protected $fillable = [
        'layout_variant_id',
        'locale',
        'tagline',
        'footer_line',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(LayoutVariant::class, 'layout_variant_id');
    }
}