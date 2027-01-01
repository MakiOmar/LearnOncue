<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\ExchangeRate;
use App\Models\CurrencySetting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CurrencyExchangeService
{
    /**
     * Update exchange rates from API.
     */
    public function updateRatesFromApi($force = false)
    {
        $settings = CurrencySetting::getSettings();
        
        if (!$settings->multi_currency_enabled || !$settings->api_provider) {
            return ['success' => false, 'message' => api_message('api_provider_not_configured')];
        }

        if (!$force && !$this->shouldUpdateRates()) {
            return ['success' => false, 'message' => api_message('rates_are_up_to_date')];
        }

        try {
            $baseCurrency = Currency::getBase();
            if (!$baseCurrency) {
                return ['success' => false, 'message' => api_message('no_base_currency_configured')];
            }

            $currencies = Currency::active()->get();
            $updatedRates = 0;
            $errors = [];

            foreach ($currencies as $currency) {
                if ($currency->id === $baseCurrency->id) {
                    continue; // Skip base currency
                }

                try {
                    $rate = $this->fetchRateFromApi($baseCurrency->code, $currency->code);
                    
                    if ($rate !== null) {
                        $this->updateExchangeRate($baseCurrency->id, $currency->id, $rate, 'api', $settings->api_provider);
                        $updatedRates++;
                    }
                } catch (\Exception $e) {
                    $errors[] = api_message('failed_to_update_rate_for', ['code' => $currency->code, 'error' => $e->getMessage()]);
                    Log::error("Currency rate update failed for {$currency->code}", [
                        'error' => $e->getMessage(),
                        'currency' => $currency->code
                    ]);
                }
            }

            CurrencySetting::updateLastApiUpdate();

            return [
                'success' => true,
                'message' => api_message('updated_exchange_rates_count', ['count' => $updatedRates]),
                'updated_rates' => $updatedRates,
                'errors' => $errors
            ];

        } catch (\Exception $e) {
            Log::error('Currency exchange rate update failed', [
                'error' => $e->getMessage(),
                'provider' => $settings->api_provider
            ]);

            return ['success' => false, 'message' => api_message('failed_to_update_exchange_rates')];
        }
    }

    /**
     * Fetch exchange rate from API.
     */
    private function fetchRateFromApi($fromCurrency, $toCurrency)
    {
        $settings = CurrencySetting::getSettings();
        
        switch ($settings->api_provider) {
            case 'fixer.io':
                return $this->fetchFromFixerIo($fromCurrency, $toCurrency);
            case 'exchangerate-api':
                return $this->fetchFromExchangeRateApi($fromCurrency, $toCurrency);
            case 'currencylayer':
                return $this->fetchFromCurrencyLayer($fromCurrency, $toCurrency);
            default:
                throw new \Exception(api_message('unsupported_api_provider', ['provider' => $settings->api_provider]));
        }
    }

    private function http(): PendingRequest
    {
        return Http::timeout(config('services.http.timeout'))
            ->connectTimeout(config('services.http.connect_timeout'));
    }

    /**
     * Fetch rate from Fixer.io API.
     */
    private function fetchFromFixerIo($fromCurrency, $toCurrency)
    {
        $settings = CurrencySetting::getSettings();
        
        $response = $this->http()->get('https://data.fixer.io/api/latest', [
            'access_key' => $settings->api_key,
            'base' => $fromCurrency,
            'symbols' => $toCurrency,
        ]);

        if ($response->successful()) {
            $data = $response->json();
            return $data['rates'][$toCurrency] ?? null;
        }

        throw new \Exception('Fixer.io API request failed');
    }

    /**
     * Fetch rate from ExchangeRate-API.
     */
    private function fetchFromExchangeRateApi($fromCurrency, $toCurrency)
    {
        $settings = CurrencySetting::getSettings();
        
        $url = $settings->api_key 
            ? "https://v6.exchangerate-api.com/v6/{$settings->api_key}/pair/{$fromCurrency}/{$toCurrency}"
            : "https://api.exchangerate-api.com/v4/latest/{$fromCurrency}";

        $response = $this->http()->get($url);

        if ($response->successful()) {
            $data = $response->json();
            
            if ($settings->api_key) {
                return $data['conversion_rate'] ?? null;
            } else {
                return $data['rates'][$toCurrency] ?? null;
            }
        }

        throw new \Exception('ExchangeRate-API request failed');
    }

    /**
     * Fetch rate from CurrencyLayer API.
     */
    private function fetchFromCurrencyLayer($fromCurrency, $toCurrency)
    {
        $settings = CurrencySetting::getSettings();
        
        $response = $this->http()->get('https://api.currencylayer.com/live', [
            'access_key' => $settings->api_key,
            'source' => $fromCurrency,
            'currencies' => $toCurrency,
        ]);

        if ($response->successful()) {
            $data = $response->json();
            $key = "{$fromCurrency}{$toCurrency}";
            return $data['quotes'][$key] ?? null;
        }

        throw new \Exception('CurrencyLayer API request failed');
    }

    /**
     * Update exchange rate in database.
     */
    private function updateExchangeRate($fromCurrencyId, $toCurrencyId, $rate, $source = 'api', $apiProvider = null)
    {
        $exchangeRate = ExchangeRate::getOrCreate($fromCurrencyId, $toCurrencyId, $rate);
        
        $exchangeRate->update([
            'rate' => $rate,
            'source' => $source,
            'api_provider' => $apiProvider,
            'last_updated' => now(),
            'expires_at' => now()->addHours(24), // API rates expire in 24 hours
            'is_active' => true,
        ]);

        return $exchangeRate;
    }

    /**
     * Check if rates should be updated.
     */
    private function shouldUpdateRates()
    {
        $settings = CurrencySetting::getSettings();
        
        if (!$settings->last_api_update) {
            return true;
        }

        return $settings->last_api_update->addHours($settings->update_interval_hours)->isPast();
    }

    /**
     * Convert amount between currencies.
     */
    public function convertAmount($amount, $fromCurrencyId, $toCurrencyId)
    {
        return ExchangeRate::convert($amount, $fromCurrencyId, $toCurrencyId);
    }

    /**
     * Get exchange rate between currencies.
     */
    public function getExchangeRate($fromCurrencyId, $toCurrencyId)
    {
        return ExchangeRate::getRate($fromCurrencyId, $toCurrencyId);
    }

    /**
     * Update manual exchange rate.
     */
    public function updateManualRate($fromCurrencyId, $toCurrencyId, $rate)
    {
        $exchangeRate = ExchangeRate::getOrCreate($fromCurrencyId, $toCurrencyId, $rate);
        
        $exchangeRate->update([
            'rate' => $rate,
            'source' => 'manual',
            'api_provider' => null,
            'last_updated' => now(),
            'expires_at' => null, // Manual rates don't expire
            'is_active' => true,
        ]);

        return $exchangeRate;
    }

    /**
     * Get all exchange rates for a currency.
     */
    public function getRatesForCurrency($currencyId)
    {
        return ExchangeRate::getRatesForCurrency($currencyId);
    }

    /**
     * Get rates that need updating.
     */
    public function getRatesNeedingUpdate()
    {
        $settings = CurrencySetting::getSettings();
        return ExchangeRate::getRatesNeedingUpdate($settings->update_interval_hours);
    }

    /**
     * Test API connection.
     */
    public function testApiConnection()
    {
        $settings = CurrencySetting::getSettings();
        
        if (!$settings->api_provider || !$settings->api_key) {
            return ['success' => false, 'message' => api_message('api_provider_or_key_not_configured')];
        }

        try {
            // Test with USD to EUR
            $rate = $this->fetchRateFromApi('USD', 'EUR');
            
            if ($rate !== null) {
                return [
                    'success' => true,
                    'message' => api_message('api_connection_successful'),
                    'test_rate' => $rate
                ];
            } else {
                return ['success' => false, 'message' => api_message('api_returned_null_rate')];
            }
        } catch (\Exception $e) {
            return ['success' => false, 'message' => api_message('api_connection_failed')];
        }
    }

    /**
     * Get available API providers.
     */
    public static function getApiProviders()
    {
        return [
            'fixer.io' => 'Fixer.io',
            'exchangerate-api' => 'ExchangeRate-API',
            'currencylayer' => 'CurrencyLayer',
        ];
    }
}
