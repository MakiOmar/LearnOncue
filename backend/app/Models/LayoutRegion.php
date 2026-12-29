<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LayoutRegion extends Model
{
    protected $fillable = [
        'key',
        'name',
    ];

    public function variants(): HasMany
    {
        return $this->hasMany(LayoutVariant::class);
    }
}