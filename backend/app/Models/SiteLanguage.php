<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SiteLanguage extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\ActiveSiteLocales::flush());
        static::deleted(fn () => \App\Support\ActiveSiteLocales::flush());
    }

    protected $fillable = [
        'code',
        'name',
        'native_name',
        'flag',
        'is_rtl',
        'is_active',
        'is_default',
        'sort_order',
    ];

    protected $casts = [
        'is_rtl' => 'boolean',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    // Relationships
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'language_code', 'code');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    // Accessors
    public function getDisplayNameAttribute()
    {
        return $this->native_name ?: $this->name;
    }

    public function getDirectionAttribute()
    {
        return $this->is_rtl ? 'rtl' : 'ltr';
    }

    // Static methods
    public static function getDefault()
    {
        return static::default()->first();
    }

    public static function getActive()
    {
        return static::active()->ordered()->get();
    }

    public static function getRtlLanguages()
    {
        return static::active()->where('is_rtl', true)->ordered()->get();
    }

    public static function getLtrLanguages()
    {
        return static::active()->where('is_rtl', false)->ordered()->get();
    }
}