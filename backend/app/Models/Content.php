<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Content extends Model
{
    use HasFactory;

    protected $table = 'content';

    protected $fillable = [
        'title_ar',
        'title_en',
        'description_ar',
        'description_en',
        'video_url',
        'hosting_type',
        'hosting_provider',
        'subject_id',
        'educational_stage_id',
        'semester_id',
        'path_id',
        'teacher_id',
        'school_id',
        'teaching_language',
        'status',
        'duration',
        'thumbnail_url',
        'education_type',
    ];

    protected $casts = [
        'duration' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (Content $content) {
            foreach (['description_ar', 'description_en'] as $field) {
                if (is_string($content->{$field})) {
                    $content->{$field} = \App\Support\HtmlSanitizer::sanitize($content->{$field});
                }
            }
        });
    }

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(ContentTranslation::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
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

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function contentTopics(): HasMany
    {
        return $this->hasMany(ContentTopic::class);
    }

    public function contentAccess(): HasMany
    {
        return $this->hasMany(ContentAccess::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeArchived($query)
    {
        return $query->where('status', 'archived');
    }

    public function scopeBySubject($query, $subjectId)
    {
        return $query->where('subject_id', $subjectId);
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

    public function scopeByTeacher($query, $teacherId)
    {
        return $query->where('teacher_id', $teacherId);
    }

    public function scopeBySchool($query, $schoolId)
    {
        return $query->where('school_id', $schoolId);
    }

    public function scopeByLanguage($query, $language)
    {
        return $query->where('teaching_language', $language);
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
    public function getDisplayTitleAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->title_ar : $this->title_en ?? $this->title_ar;
    }

    public function getDisplayDescriptionAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->description_ar : $this->description_en;
    }

    public function getFormattedDurationAttribute()
    {
        if (!$this->duration) return null;
        
        $hours = floor($this->duration / 3600);
        $minutes = floor(($this->duration % 3600) / 60);
        $seconds = $this->duration % 60;
        
        if ($hours > 0) {
            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }
        
        return sprintf('%02d:%02d', $minutes, $seconds);
    }
} 