<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class EducationalStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'description',
        'description_ar',
        'age_min',
        'age_max',
        'sort_order',
        'is_active',
        'education_type',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'age_min' => 'integer',
        'age_max' => 'integer',
        'sort_order' => 'integer',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(EducationalStageTranslation::class);
    }

    public function schoolTypes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolType::class, 'educational_stage_school_types')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    public function educationalPaths(): HasMany
    {
        return $this->hasMany(EducationalPath::class, 'educational_stage_id');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function subjectRelations(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_educational_stages')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function userEducationalStages(): HasMany
    {
        return $this->hasMany(UserEducationalStage::class);
    }

    public function content(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(Level::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeK12($query)
    {
        return $query->where('education_type', 'k12');
    }

    public function scopeUniversity($query)
    {
        return $query->where('education_type', 'university');
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en ?? $this->name;
    }
} 