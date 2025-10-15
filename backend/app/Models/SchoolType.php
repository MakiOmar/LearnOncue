<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SchoolType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'category',
        'teaching_language',
        'description_ar',
        'description_en',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relationships
    public function schools(): HasMany
    {
        return $this->hasMany(School::class);
    }

    public function educationalStages(): BelongsToMany
    {
        return $this->belongsToMany(EducationalStage::class, 'educational_stage_school_types')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function subjectRelations(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_school_types')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInternational($query)
    {
        return $query->where('category', 'International');
    }

    public function scopeNational($query)
    {
        return $query->where('category', 'National');
    }

    public function scopeOfficialLanguage($query)
    {
        return $query->where('category', 'Official Language');
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en ?? $this->name;
    }

    public function getDisplayDescriptionAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->description_ar : $this->description_en;
    }
} 