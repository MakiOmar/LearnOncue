<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class ExchangeRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'from_currency_id',
        'to_currency_id',
        'rate',
        'source',
        'api_provider',
        'last_updated',
        'expires_at',
        'is_active',
    ];

    protected $casts = [
        'rate' => 'decimal:8',
        'last_updated' => 'datetime',
        'expires_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Get the currency this rate is from.
     */
    public function fromCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'from_currency_id');
    }

    /**
     * Get the currency this rate is to.
     */
    public function toCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'to_currency_id');
    }

    /**
     * Scope to get only active exchange rates.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get rates that haven't expired.
     */
    public function scopeNotExpired($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Scope to get rates from a specific currency.
     */
    public function scopeFromCurrency($query, $currencyId)
    {
        return $query->where('from_currency_id', $currencyId);
    }

    /**
     * Scope to get rates to a specific currency.
     */
    public function scopeToCurrency($query, $currencyId)
    {
        return $query->where('to_currency_id', $currencyId);
    }

    /**
     * Scope to get rates from a specific source.
     */
    public function scopeFromSource($query, $source)
    {
        return $query->where('source', $source);
    }

    /**
     * Check if the exchange rate is expired.
     */
    public function isExpired()
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Check if the exchange rate needs updating.
     */
    public function needsUpdate($intervalHours = 24)
    {
        if (!$this->last_updated) {
            return true;
        }

        return $this->last_updated->addHours($intervalHours)->isPast();
    }

    /**
     * Update the exchange rate.
     */
    public function updateRate($newRate, $source = 'manual', $apiProvider = null)
    {
        $this->update([
            'rate' => $newRate,
            'source' => $source,
            'api_provider' => $apiProvider,
            'last_updated' => now(),
        ]);

        return $this;
    }

    /**
     * Get or create exchange rate between two currencies.
     */
    public static function getOrCreate($fromCurrencyId, $toCurrencyId, $defaultRate = 1.0)
    {
        if ($fromCurrencyId === $toCurrencyId) {
            return null; // Same currency, no exchange rate needed
        }

        $exchangeRate = static::where('from_currency_id', $fromCurrencyId)
            ->where('to_currency_id', $toCurrencyId)
            ->first();

        if (!$exchangeRate) {
            $exchangeRate = static::create([
                'from_currency_id' => $fromCurrencyId,
                'to_currency_id' => $toCurrencyId,
                'rate' => $defaultRate,
                'source' => 'manual',
                'last_updated' => now(),
                'is_active' => true,
            ]);
        }

        return $exchangeRate;
    }

    /**
     * Get exchange rate between two currencies.
     */
    public static function getRate($fromCurrencyId, $toCurrencyId)
    {
        if ($fromCurrencyId === $toCurrencyId) {
            return 1.0;
        }

        $exchangeRate = static::active()
            ->notExpired()
            ->where('from_currency_id', $fromCurrencyId)
            ->where('to_currency_id', $toCurrencyId)
            ->first();

        if ($exchangeRate) {
            return $exchangeRate->rate;
        }

        // Try reverse rate
        $reverseRate = static::active()
            ->notExpired()
            ->where('from_currency_id', $toCurrencyId)
            ->where('to_currency_id', $fromCurrencyId)
            ->first();

        if ($reverseRate) {
            return 1 / $reverseRate->rate;
        }

        return null;
    }

    /**
     * Convert amount between currencies.
     */
    public static function convert($amount, $fromCurrencyId, $toCurrencyId)
    {
        $rate = static::getRate($fromCurrencyId, $toCurrencyId);
        
        if ($rate === null) {
            return null;
        }

        return $amount * $rate;
    }

    /**
     * Get all exchange rates for a currency.
     */
    public static function getRatesForCurrency($currencyId)
    {
        return static::active()
            ->notExpired()
            ->where(function ($query) use ($currencyId) {
                $query->where('from_currency_id', $currencyId)
                      ->orWhere('to_currency_id', $currencyId);
            })
            ->with(['fromCurrency', 'toCurrency'])
            ->get();
    }

    /**
     * Mark rates as expired.
     */
    public static function markExpired($currencyId = null)
    {
        $query = static::where('expires_at', '<=', now());
        
        if ($currencyId) {
            $query->where(function ($q) use ($currencyId) {
                $q->where('from_currency_id', $currencyId)
                  ->orWhere('to_currency_id', $currencyId);
            });
        }

        return $query->update(['is_active' => false]);
    }

    /**
     * Get rates that need updating.
     */
    public static function getRatesNeedingUpdate($intervalHours = 24)
    {
        return static::active()
            ->where('source', 'api')
            ->where(function ($query) use ($intervalHours) {
                $query->whereNull('last_updated')
                      ->orWhere('last_updated', '<', now()->subHours($intervalHours));
            })
            ->with(['fromCurrency', 'toCurrency'])
            ->get();
    }
}
