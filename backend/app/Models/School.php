<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'name_ar',
        'name_en',
        'address',
        'phone',
        'email',
        'website',
        'logo_url',
        'school_type_id',
        'subscription_plan',
        'is_active',
        'max_teachers',
        'max_students',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'max_teachers' => 'integer',
        'max_students' => 'integer',
    ];

    // Relationships
    public function translations(): HasMany
    {
        return $this->hasMany(SchoolTranslation::class);
    }

    public function schoolType(): BelongsTo
    {
        return $this->belongsTo(SchoolType::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function content(): HasMany
    {
        return $this->hasMany(Content::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByType($query, $type)
    {
        return $query->whereHas('schoolType', function ($q) use ($type) {
            $q->where('category', $type);
        });
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en ?? $this->name;
    }

    public function getTeachersCountAttribute()
    {
        return $this->users()->whereIn('role', ['school_teacher', 'teacher'])->count();
    }

    public function getStudentsCountAttribute()
    {
        return $this->users()->whereIn('role', ['school_student', 'student'])->count();
    }

    public function getIsAtCapacityAttribute()
    {
        return $this->teachers_count >= $this->max_teachers || $this->students_count >= $this->max_students;
    }
} 