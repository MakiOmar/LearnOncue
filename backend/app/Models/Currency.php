<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Currency extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'position',
        'decimal_places',
        'decimal_separator',
        'thousands_separator',
        'is_active',
        'is_default',
        'is_base',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'is_base' => 'boolean',
        'decimal_places' => 'integer',
        'sort_order' => 'integer',
    ];

    /**
     * Get exchange rates where this currency is the base currency.
     */
    public function translations(): HasMany
    {
        return $this->hasMany(CurrencyTranslation::class);
    }

    public function fromExchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class, 'from_currency_id');
    }

    /**
     * Get exchange rates where this currency is the target currency.
     */
    public function toExchangeRates(): HasMany
    {
        return $this->hasMany(ExchangeRate::class, 'to_currency_id');
    }

    /**
     * Get courses using this currency.
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /**
     * Get lessons using this currency.
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class);
    }

    /**
     * Get purchases made in this currency.
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(CoursePurchase::class);
    }

    /**
     * Scope to get only active currencies.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get currencies ordered by sort order.
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Get the default currency.
     */
    public static function defaultCode(): ?string
    {
        return CurrencySetting::query()->with('defaultCurrency:id,code')->first()?->defaultCurrency?->code
            ?? static::where('is_default', true)->value('code');
    }

    public static function getDefault()
    {
        return static::where('is_default', true)->first();
    }

    /**
     * Get the base currency for exchange rates.
     */
    public static function getBase()
    {
        return static::where('is_base', true)->first();
    }

    /**
     * Format an amount in this currency.
     */
    public function formatAmount($amount, $locale = 'en')
    {
        $formattedAmount = number_format(
            $amount,
            $this->decimal_places,
            $this->decimal_separator,
            $this->thousands_separator
        );

        $symbol = $this->localizedSymbol($locale);

        if ($this->position === 'before') {
            return $symbol . $formattedAmount;
        } else {
            return $formattedAmount . ' ' . $symbol;
        }
    }

    /**
     * Get exchange rate to another currency.
     */
    public function getExchangeRateTo($toCurrencyId)
    {
        if ($this->id === $toCurrencyId) {
            return 1.0;
        }

        $exchangeRate = ExchangeRate::where('from_currency_id', $this->id)
            ->where('to_currency_id', $toCurrencyId)
            ->where('is_active', true)
            ->first();

        if ($exchangeRate) {
            return $exchangeRate->rate;
        }

        // Try reverse rate
        $reverseRate = ExchangeRate::where('from_currency_id', $toCurrencyId)
            ->where('to_currency_id', $this->id)
            ->where('is_active', true)
            ->first();

        if ($reverseRate) {
            return 1 / $reverseRate->rate;
        }

        return null;
    }

    /**
     * Convert amount to another currency.
     */
    public function convertTo($amount, $toCurrencyId)
    {
        $rate = $this->getExchangeRateTo($toCurrencyId);
        
        if ($rate === null) {
            return null;
        }

        return $amount * $rate;
    }

    /**
     * Get display name based on locale.
     */
    public function getDisplayName($locale = 'en')
    {
        $row = $this->relationLoaded('translations')
            ? $this->translations->firstWhere('locale', $locale)
            : $this->translations()->where('locale', $locale)->first();

        return is_string($row?->name) && $row->name !== '' ? $row->name : (string) $this->name;
    }

    public function localizedSymbol($locale = 'en'): string
    {
        $row = $this->relationLoaded('translations')
            ? $this->translations->firstWhere('locale', $locale)
            : $this->translations()->where('locale', $locale)->first();

        return is_string($row?->symbol) && $row->symbol !== '' ? $row->symbol : (string) $this->symbol;
    }

    /**
     * Get all available currencies for frontend.
     */
    public static function getForFrontend($locale = 'en')
    {
        return static::active()
            ->ordered()
            ->with('translations')
            ->limit(\App\Support\Pagination::catalogCap())
            ->get()
            ->map(function ($currency) use ($locale) {
                return [
                    'id' => $currency->id,
                    'code' => $currency->code,
                    'name' => $currency->getDisplayName($locale),
                    'symbol' => $currency->localizedSymbol($locale),
                    'position' => $currency->position,
                    'decimal_places' => $currency->decimal_places,
                    'is_default' => $currency->is_default,
                ];
            });
    }
}
