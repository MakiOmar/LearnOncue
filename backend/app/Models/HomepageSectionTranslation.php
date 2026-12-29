<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomepageSectionTranslation extends Model
{
    protected $fillable = [
        'homepage_section_id',
        'locale',
        'title',
        'subtitle',
        'promo_subline',
        'eyebrow',
        'badge',
        'body',
        'primary_button_label',
        'secondary_button_label',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(HomepageSection::class, 'homepage_section_id');
    }
}