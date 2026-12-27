<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EducationalPath extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'educational_stage_id',
        'path_type',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(EducationalPathTranslation::class);
    }

    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'path_id');
    }

    public function userEducationalPaths(): HasMany
    {
        return $this->hasMany(UserEducationalPath::class, 'path_id');
    }

    public function subjectRelations(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_educational_paths')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function userRelations(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_educational_paths')
                    ->withPivot('is_current', 'is_teaching', 'sort_order')
                    ->withTimestamps();
    }

    public function schoolTypes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolType::class, 'educational_path_school_types')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(Level::class, 'educational_path_levels')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function content(): HasMany
    {
        return $this->hasMany(Content::class, 'path_id');
    }

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_educational_paths')
            ->withPivot('is_required', 'sort_order')
            ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeScientific($query)
    {
        return $query->where('path_type', 'scientific');
    }

    public function scopeLiterature($query)
    {
        return $query->where('path_type', 'literature');
    }

    public function scopeByStage($query, $stageId)
    {
        return $query->where('educational_stage_id', $stageId);
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en ?? $this->name;
    }
} 