<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoursePurchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'lesson_id',
        'purchase_type',
        'amount',
        'discount_amount',
        'final_amount',
        'currency',
        'payment_status',
        'payment_method',
        'transaction_id',
        'payment_details',
        'purchased_at',
        'expires_at',
        'metadata',
        'academic_year',
        'instructor_id',
        'open_slot',
    ];

    public const OPEN_SLOT = 'open';

    protected $casts = [
        'amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'purchased_at' => 'datetime',
        'expires_at' => 'datetime',
        'metadata' => 'array',
        'payment_details' => 'array',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    // Scopes
    public function scopeCompleted($query)
    {
        return $query->where('payment_status', 'completed');
    }

    public function scopePending($query)
    {
        return $query->where('payment_status', 'pending');
    }

    public function scopeFailed($query)
    {
        return $query->where('payment_status', 'failed');
    }

    public function scopeRefunded($query)
    {
        return $query->where('payment_status', 'refunded');
    }

    public function scopeByUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByCourse($query, $courseId)
    {
        return $query->where('course_id', $courseId);
    }

    public function scopeByLesson($query, $lessonId)
    {
        return $query->where('lesson_id', $lessonId);
    }

    public function scopeByType($query, $type)
    {
        return $query->where('purchase_type', $type);
    }

    public function scopeActive($query)
    {
        return $query->where('payment_status', 'completed')
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
    }

    // Accessors
    public function getIsActiveAttribute()
    {
        return $this->payment_status === 'completed' && 
               ($this->expires_at === null || $this->expires_at > now());
    }

    public function getIsExpiredAttribute()
    {
        return $this->expires_at && $this->expires_at <= now();
    }

    public function getDiscountPercentageAttribute()
    {
        if ($this->discount_amount <= 0) return 0;
        return round(($this->discount_amount / $this->amount) * 100, 2);
    }

    // Methods
    public function markAsCompleted($transactionId = null, $paymentMethod = null, $paymentDetails = null)
    {
        $this->update([
            'payment_status' => 'completed',
            'transaction_id' => $transactionId,
            'payment_method' => $paymentMethod,
            'payment_details' => $paymentDetails,
            'purchased_at' => now(),
        ]);
    }

    public function markAsFailed($reason = null)
    {
        $this->update([
            'payment_status' => 'failed',
            'payment_details' => array_merge($this->payment_details ?? [], [
                'failure_reason' => $reason,
                'failed_at' => now()->toISOString(),
            ]),
        ]);
    }

    public function markAsRefunded($reason = null, $refundAmount = null)
    {
        $this->update([
            'payment_status' => 'refunded',
            'payment_details' => array_merge($this->payment_details ?? [], [
                'refund_reason' => $reason,
                'refund_amount' => $refundAmount ?? $this->final_amount,
                'refunded_at' => now()->toISOString(),
            ]),
        ]);
    }

    public function calculateDiscount($discountPercentage = null, $discountAmount = null)
    {
        if ($discountAmount) {
            $this->discount_amount = $discountAmount;
        } elseif ($discountPercentage) {
            $this->discount_amount = ($this->amount * $discountPercentage) / 100;
        }

        $this->final_amount = $this->amount - $this->discount_amount;
        $this->save();
    }

    public function getMetadata($key = null)
    {
        if ($key) {
            return $this->metadata[$key] ?? null;
        }
        return $this->metadata ?? [];
    }

    public function setMetadata($key, $value = null)
    {
        $metadata = $this->metadata ?? [];
        
        if (is_array($key)) {
            $metadata = array_merge($metadata, $key);
        } else {
            $metadata[$key] = $value;
        }
        
        $this->update(['metadata' => $metadata]);
    }

    public function getPurchaseTitle()
    {
        if ($this->course) {
            return $this->course->title;
        } elseif ($this->lesson) {
            return $this->lesson->title;
        }
        return 'Unknown Purchase';
    }

    public function getPurchaseDescription()
    {
        $type = ucfirst($this->purchase_type);
        $title = $this->getPurchaseTitle();
        return "{$type}: {$title}";
    }
}
