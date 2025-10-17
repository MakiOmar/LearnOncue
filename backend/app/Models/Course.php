<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'title_ar',
        'title_en',
        'description',
        'description_ar',
        'description_en',
        'slug',
        'thumbnail',
        'cover_image',
        'instructor_id',
        'educational_stage_id',
        'school_type_id',
        'level_id',
        'subject_id',
        'price',
        'sale_price',
        'pricing_type',
        'status',
        'duration_hours',
        'lessons_count',
        'students_count',
        'rating',
        'reviews_count',
        'is_featured',
        'is_certificate_available',
        'certificate_template',
        'tags',
        'prerequisites',
        'learning_objectives',
        'target_audience',
        'faqs',
        'published_at',
        'sort_order',
        'currency_id',
        'price_usd',
        'sale_price_usd',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'price_usd' => 'decimal:2',
        'sale_price_usd' => 'decimal:2',
        'rating' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_certificate_available' => 'boolean',
        'tags' => 'array',
        'prerequisites' => 'array',
        'learning_objectives' => 'array',
        'target_audience' => 'array',
        'faqs' => 'array',
        'published_at' => 'datetime',
    ];

    // Relationships
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function educationalStage(): BelongsTo
    {
        return $this->belongsTo(EducationalStage::class);
    }

    public function schoolType(): BelongsTo
    {
        return $this->belongsTo(SchoolType::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('order_index');
    }

    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(CoursePurchase::class);
    }

    public function enrolledUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_enrollments')
            ->withPivot(['status', 'progress_percentage', 'enrolled_at', 'completed_at'])
            ->withTimestamps();
    }

    public function educationalPaths(): BelongsToMany
    {
        return $this->belongsToMany(EducationalPath::class, 'course_educational_paths')
            ->withPivot('is_required', 'sort_order')
            ->withTimestamps();
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeByInstructor($query, $instructorId)
    {
        return $query->where('instructor_id', $instructorId);
    }

    public function scopeByStage($query, $stageId)
    {
        return $query->where('educational_stage_id', $stageId);
    }

    public function scopeByLevel($query, $levelId)
    {
        return $query->where('level_id', $levelId);
    }

    public function scopeBySubject($query, $subjectId)
    {
        return $query->where('subject_id', $subjectId);
    }

    public function scopeByPriceRange($query, $min, $max)
    {
        return $query->whereBetween('price', [$min, $max]);
    }

    public function scopeFree($query)
    {
        return $query->where('pricing_type', 'free');
    }

    public function scopePaid($query)
    {
        return $query->where('pricing_type', 'paid');
    }

    public function scopeByRating($query, $minRating)
    {
        return $query->where('rating', '>=', $minRating);
    }

    // Accessors
    public function getDisplayTitleAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->title_ar : $this->title_en ?? $this->title;
    }

    public function getDisplayDescriptionAttribute()
    {
        return app()->getLocale() === 'ar' ? $this->description_ar : $this->description_en ?? $this->description;
    }

    public function getFinalPriceAttribute()
    {
        return $this->sale_price ?? $this->price;
    }

    public function getIsOnSaleAttribute()
    {
        return $this->sale_price && $this->sale_price < $this->price;
    }

    public function getDiscountPercentageAttribute()
    {
        if (!$this->is_on_sale) return 0;
        return round((($this->price - $this->sale_price) / $this->price) * 100);
    }

    public function getDurationFormattedAttribute()
    {
        $hours = floor($this->duration_hours);
        $minutes = ($this->duration_hours - $hours) * 60;
        
        if ($hours > 0 && $minutes > 0) {
            return "{$hours}h {$minutes}m";
        } elseif ($hours > 0) {
            return "{$hours}h";
        } else {
            return "{$minutes}m";
        }
    }

    // Methods
    public function updateStats()
    {
        $this->update([
            'lessons_count' => $this->lessons()->count(),
            'students_count' => $this->enrollments()->where('status', 'active')->count(),
        ]);
    }

    public function calculateRating()
    {
        // This would typically come from reviews table
        // For now, we'll keep the existing rating
        return $this->rating;
    }

    public function isEnrolledBy($userId)
    {
        return $this->enrollments()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->exists();
    }

    public function isPurchasedBy($userId)
    {
        return $this->purchases()
            ->where('user_id', $userId)
            ->where('payment_status', 'completed')
            ->exists();
    }

    public function canAccess($userId)
    {
        return $this->isEnrolledBy($userId) || $this->isPurchasedBy($userId) || $this->pricing_type === 'free';
    }
}
