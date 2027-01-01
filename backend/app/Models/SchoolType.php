<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SchoolType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'teaching_language',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function translations(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SchoolTypeTranslation::class);
    }

    public function educationalStages(): BelongsToMany
    {
        return $this->belongsToMany(EducationalStage::class, 'educational_stage_school_types')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function courses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Course::class);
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
        return (string) $this->name;
    }

    public function getDisplayDescriptionAttribute()
    {
        $locale = app()->getLocale();
        $row = $this->relationLoaded('translations')
            ? $this->translations->firstWhere('locale', $locale)
            : $this->translations()->where('locale', $locale)->first();

        return is_string($row?->description) ? $row->description : '';
    }
} 