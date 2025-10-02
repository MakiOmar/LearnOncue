<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserEducationalPath extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'path_id',
        'is_current',
    ];

    protected $casts = [
        'is_current' => 'boolean',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function path(): BelongsTo
    {
        return $this->belongsTo(EducationalPath::class, 'path_id');
    }

    // Scopes
    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    public function scopeScientific($query)
    {
        return $query->whereHas('path', function ($q) {
            $q->where('path_type', 'scientific');
        });
    }

    public function scopeLiterature($query)
    {
        return $query->whereHas('path', function ($q) {
            $q->where('path_type', 'literature');
        });
    }
} 