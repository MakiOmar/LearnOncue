<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSettingTranslation extends Model
{
    protected $fillable = [
        'locale',
        'site_name',
        'site_tagline',
        'hero_title',
        'hero_subtitle',
        'footer_text',
    ];
}
