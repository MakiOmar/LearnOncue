<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Level extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'educational_stage_id',
        'level_number',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'level_number' => 'integer',
        'sort_order' => 'integer',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(LevelTranslation::class);
    }

    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_levels')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function educationalPaths(): BelongsToMany
    {
        return $this->belongsToMany(EducationalPath::class, 'educational_path_levels')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByStage($query, $stageId)
    {
        return $query->where('educational_stage_id', $stageId);
    }

    public function scopeByNumber($query, $number)
    {
        return $query->where('level_number', $number);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('level_number');
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en ?? $this->name;
    }

    public function getFullNameAttribute()
    {
        return $this->educationalStage->name . ' - ' . $this->name;
    }
}
