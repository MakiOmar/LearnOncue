<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserEducationalStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'educational_stage_id',
        'is_current',
        'is_teaching',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'is_teaching' => 'boolean',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }

    // Scopes
    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    public function scopeTeaching($query)
    {
        return $query->where('is_teaching', true);
    }

    public function scopeLearning($query)
    {
        return $query->where('is_teaching', false);
    }
} 