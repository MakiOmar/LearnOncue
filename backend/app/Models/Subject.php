<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'thumbnail',
        'thumbnail_alt',
        'category',
        'semester_id',
        'path_id',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(SubjectTranslation::class);
    }

    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function path(): BelongsTo
    {
        return $this->belongsTo(EducationalPath::class, 'path_id');
    }

    public function educationalPath(): BelongsTo
    {
        return $this->belongsTo(EducationalPath::class, 'path_id');
    }

    public function content(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    public function userSubjects(): HasMany
    {
        return $this->hasMany(UserSubject::class);
    }


    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function levels(): BelongsToMany
    {
        return $this->belongsToMany(Level::class, 'subject_levels')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public static function countForStageSubquery(): Builder
    {
        return static::query()->selectRaw('count(*)')->where(function (Builder $query) {
            $query->whereColumn('subjects.educational_stage_id', 'educational_stages.id')
                ->orWhereExists(fn ($pivot) => $pivot->selectRaw('1')->from('subject_educational_stages')
                    ->whereColumn('subject_educational_stages.subject_id', 'subjects.id')
                    ->whereColumn('subject_educational_stages.educational_stage_id', 'educational_stages.id'));
        });
    }

    public function educationalStages(): BelongsToMany
    {
        return $this->belongsToMany(EducationalStage::class, 'subject_educational_stages')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function schoolTypes(): BelongsToMany
    {
        return $this->belongsToMany(SchoolType::class, 'subject_school_types')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    public function educationalPaths(): BelongsToMany
    {
        return $this->belongsToMany(EducationalPath::class, 'subject_educational_paths')
                    ->withPivot('is_required', 'sort_order')
                    ->withTimestamps();
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByStage($query, $stageId)
    {
        return $query->where('educational_stage_id', $stageId);
    }

    public function scopeBySemester($query, $semesterId)
    {
        return $query->where('semester_id', $semesterId);
    }

    public function scopeByPath($query, $pathId)
    {
        return $query->where('path_id', $pathId);
    }

    public function scopeCore($query)
    {
        return $query->where('category', 'Core');
    }

    public function scopeAdditional($query)
    {
        return $query->where('category', 'Additional');
    }

    public function scopeScientificPath($query)
    {
        return $query->where('category', 'Scientific Path');
    }

    public function scopeLiteraturePath($query)
    {
        return $query->where('category', 'Literature Path');
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return (string) $this->name;
    }
} 