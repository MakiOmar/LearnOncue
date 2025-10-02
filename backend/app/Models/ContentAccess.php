<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentAccess extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content_id',
        'access_type',
        'assigned_by',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    // Scopes
    public function scopeByType($query, $type)
    {
        return $query->where('access_type', $type);
    }

    public function scopePurchased($query)
    {
        return $query->where('access_type', 'purchased');
    }

    public function scopeAssigned($query)
    {
        return $query->where('access_type', 'assigned');
    }

    public function scopeFree($query)
    {
        return $query->where('access_type', 'free');
    }

    public function scopeSchool($query)
    {
        return $query->where('access_type', 'school');
    }

    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', now());
    }

    // Accessors
    public function getIsExpiredAttribute()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function getIsActiveAttribute()
    {
        return !$this->is_expired;
    }
} 