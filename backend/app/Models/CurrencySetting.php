<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CurrencySetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'multi_currency_enabled',
        'default_currency_id',
        'exchange_rate_source',
        'api_provider',
        'api_key',
        'update_interval_hours',
        'last_api_update',
        'auto_update_enabled',
    ];

    protected $casts = [
        'multi_currency_enabled' => 'boolean',
        'auto_update_enabled' => 'boolean',
        'update_interval_hours' => 'integer',
        'last_api_update' => 'datetime',
    ];

    /**
     * Get the default currency.
     */
    public function defaultCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'default_currency_id');
    }

    /**
     * Get or create the currency settings.
     */
    public static function getSettings()
    {
        $settings = static::first();
        
        if (!$settings) {
            $settings = static::create([
                'multi_currency_enabled' => false,
                'exchange_rate_source' => 'manual',
                'update_interval_hours' => 24,
                'auto_update_enabled' => false,
            ]);
        }

        return $settings;
    }

    /**
     * Update currency settings.
     */
    public static function updateSettings(array $data)
    {
        $settings = static::getSettings();
        $settings->update($data);
        return $settings;
    }

    /**
     * Check if multi-currency is enabled.
     */
    public static function isMultiCurrencyEnabled()
    {
        return static::getSettings()->multi_currency_enabled;
    }

    /**
     * Get the default currency.
     */
    public static function getDefaultCurrency()
    {
        $settings = static::getSettings();
        
        if ($settings->default_currency_id) {
            return Currency::find($settings->default_currency_id);
        }

        return Currency::getDefault();
    }

    /**
     * Get exchange rate source.
     */
    public static function getExchangeRateSource()
    {
        return static::getSettings()->exchange_rate_source;
    }

    /**
     * Get API provider.
     */
    public static function getApiProvider()
    {
        return static::getSettings()->api_provider;
    }

    /**
     * Get API key.
     */
    public static function getApiKey()
    {
        return static::getSettings()->api_key;
    }

    /**
     * Get update interval in hours.
     */
    public static function getUpdateInterval()
    {
        return static::getSettings()->update_interval_hours;
    }

    /**
     * Check if auto-update is enabled.
     */
    public static function isAutoUpdateEnabled()
    {
        return static::getSettings()->auto_update_enabled;
    }

    /**
     * Update last API update timestamp.
     */
    public static function updateLastApiUpdate()
    {
        $settings = static::getSettings();
        $settings->update(['last_api_update' => now()]);
        return $settings;
    }

    /**
     * Check if API update is needed.
     */
    public static function needsApiUpdate()
    {
        $settings = static::getSettings();
        
        if (!$settings->auto_update_enabled || !$settings->last_api_update) {
            return true;
        }

        return $settings->last_api_update->addHours($settings->update_interval_hours)->isPast();
    }

    /**
     * Get settings for frontend.
     */
    public static function getForFrontend()
    {
        $settings = static::getSettings();
        $defaultCurrency = $settings->defaultCurrency;

        return [
            'multi_currency_enabled' => $settings->multi_currency_enabled,
            'default_currency_id' => $settings->default_currency_id,
            'default_currency' => $defaultCurrency ? [
                'id' => $defaultCurrency->id,
                'code' => $defaultCurrency->code,
                'name' => $defaultCurrency->name,
                'name_ar' => $defaultCurrency->name_ar,
                'symbol' => $defaultCurrency->symbol,
                'symbol_ar' => $defaultCurrency->symbol_ar,
            ] : null,
            'exchange_rate_source' => $settings->exchange_rate_source,
            'api_provider' => $settings->api_provider,
            'api_key_set' => filled($settings->api_key),
            'update_interval_hours' => $settings->update_interval_hours,
            'auto_update_enabled' => $settings->auto_update_enabled,
            'last_api_update' => $settings->last_api_update,
        ];
    }
}
