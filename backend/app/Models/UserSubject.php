<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSubject extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'subject_id',
        'proficiency_level',
        'is_teaching',
    ];

    protected $casts = [
        'is_teaching' => 'boolean',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    // Scopes
    public function scopeTeaching($query)
    {
        return $query->where('is_teaching', true);
    }

    public function scopeLearning($query)
    {
        return $query->where('is_teaching', false);
    }

    public function scopeByProficiency($query, $level)
    {
        return $query->where('proficiency_level', $level);
    }

    public function scopeBeginner($query)
    {
        return $query->where('proficiency_level', 'beginner');
    }

    public function scopeIntermediate($query)
    {
        return $query->where('proficiency_level', 'intermediate');
    }

    public function scopeAdvanced($query)
    {
        return $query->where('proficiency_level', 'advanced');
    }

    public function scopeExpert($query)
    {
        return $query->where('proficiency_level', 'expert');
    }
} 