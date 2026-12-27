<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentTopicTranslation extends Model
{
    protected $fillable = [
        'content_topic_id',
        'locale',
        'name',
    ];

    public function contentTopic(): BelongsTo
    {
        return $this->belongsTo(ContentTopic::class);
    }
}