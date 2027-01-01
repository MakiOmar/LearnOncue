<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRequest extends Model
{
    public const OPEN_SLOT = 'open';

    protected $fillable = [
        'user_id',
        'course_id',
        'academic_year',
        'course_purchase_id',
        'open_slot',
        'reviewed_by',
        'status',
        'payment_method',
        'raw_reference',
        'normalized_reference',
        'amount',
        'notes',
        'rejection_reason',
        'reviewed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(CoursePurchase::class, 'course_purchase_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isOpen(): bool
    {
        return $this->open_slot === self::OPEN_SLOT && $this->status === 'pending';
    }

    public function scopeOpen($query)
    {
        return $query->where('open_slot', self::OPEN_SLOT)->where('status', 'pending');
    }
}
