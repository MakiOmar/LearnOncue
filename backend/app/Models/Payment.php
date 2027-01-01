<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const OPEN_SLOT = 'open';

    protected $fillable = [
        'user_id',
        'course_id',
        'course_purchase_id',
        'academic_year',
        'gateway',
        'merchant_ref_num',
        'gateway_reference',
        'gateway_payment_reference',
        'gateway_order_status',
        'amount',
        'gateway_fees',
        'currency',
        'status',
        'open_slot',
        'gateway_meta',
        'expires_at',
        'paid_at',
        'last_status_checked_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'gateway_fees' => 'decimal:2',
        'gateway_meta' => 'array',
        'expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'last_status_checked_at' => 'datetime',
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

    public function isOpen(): bool
    {
        return $this->open_slot === self::OPEN_SLOT && $this->status === 'pending';
    }

    public function scopeOpen($query)
    {
        return $query->where('open_slot', self::OPEN_SLOT)->where('status', 'pending');
    }

    public function markTerminal(string $status): void
    {
        $this->update([
            'status' => $status,
            'open_slot' => null,
        ]);
    }
}
