<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\CurrencySetting;
use App\Models\ExchangeRate;
use App\Services\CurrencyExchangeService;
use App\Support\Pagination;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CurrencyController extends Controller
{
    use ApiResponse;

    public function __construct()
    {
        // Middleware is handled in routes
    }

    /**
     * Display a listing of currencies.
     */
    public function index(Request $request)
    {
        $query = Currency::query();

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Search
        if ($request->has('search')) {
            $search = (string) $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', '%'.$search.'%');
                $q->orWhere(function ($translated) use ($search) {
                    \App\Support\LocaleListing::searchTranslation($translated, 'name', $search);
                });
            });
        }

        \App\Support\LocaleListing::constrainReference($query);
        $currencies = $query->ordered()->limit(Pagination::catalogCap())->get();
        \App\Support\TranslationApiHelper::presentCurrencies($currencies, $request, false);

        return $this->successResponse($currencies, api_message('currencies_retrieved_successfully'));
    }

    /**
     * Store a newly created currency.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'code' => 'required|string|max:3|unique:currencies,code',
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'symbol' => 'prohibited',
            'symbol_ar' => 'prohibited',
            'position' => 'required|in:before,after',
            'decimal_places' => 'integer|min:0|max:4',
            'decimal_separator' => 'string|max:1',
            'thousands_separator' => 'string|max:1',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'is_base' => 'boolean',
            'sort_order' => 'integer|min:0',
        ], app(\App\Services\TranslationWriteService::class)->nestedTranslationRules(['name', 'symbol'], 255, true, ['name', 'symbol'])));
        $translations = \App\Support\NestedTranslations::pull($validated);
        $validated['name'] = \App\Support\NestedTranslations::defaultText($translations, 'name');
        $validated['symbol'] = \App\Support\NestedTranslations::defaultText($translations, 'symbol');

        DB::beginTransaction();
        try {
            // If this is set as default, unset other defaults
            if ($validated['is_default'] ?? false) {
                Currency::where('is_default', true)->update(['is_default' => false]);
            }

            // If this is set as base, unset other bases
            if ($validated['is_base'] ?? false) {
                Currency::where('is_base', true)->update(['is_base' => false]);
            }

            $currency = Currency::create($validated);
            app(\App\Services\TranslationWriteService::class)->syncCurrency($currency, $translations);

            DB::commit();
            \App\Support\TranslationApiHelper::presentCurrencies(collect([$currency]), $request, false);
            return $this->successResponse($currency, api_message('currency_created_successfully'), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_create_currency'), 500);
        }
    }

    /**
     * Display the specified currency.
     */
    public function show(Request $request, Currency $currency)
    {
        $currency->load(['fromExchangeRates.toCurrency', 'toExchangeRates.fromCurrency']);
        \App\Support\TranslationApiHelper::presentCurrencies(collect([$currency]), $request, false);
        return $this->successResponse($currency, api_message('currency_retrieved_successfully'));
    }

    /**
     * Update the specified currency.
     */
    public function update(Request $request, Currency $currency)
    {
        $validated = $request->validate(array_merge([
            'code' => ['sometimes', 'required', 'string', 'max:3', Rule::unique('currencies')->ignore($currency->id)],
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'symbol' => 'prohibited',
            'symbol_ar' => 'prohibited',
            'position' => 'sometimes|required|in:before,after',
            'decimal_places' => 'integer|min:0|max:4',
            'decimal_separator' => 'string|max:1',
            'thousands_separator' => 'string|max:1',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'is_base' => 'boolean',
            'sort_order' => 'integer|min:0',
        ], app(\App\Services\TranslationWriteService::class)->nestedTranslationRules(['name', 'symbol'], 255)));
        $translations = \App\Support\NestedTranslations::pull($validated);

        DB::beginTransaction();
        try {
            // If this is set as default, unset other defaults
            if (isset($validated['is_default']) && $validated['is_default']) {
                Currency::where('is_default', true)->where('id', '!=', $currency->id)->update(['is_default' => false]);
            }

            // If this is set as base, unset other bases
            if (isset($validated['is_base']) && $validated['is_base']) {
                Currency::where('is_base', true)->where('id', '!=', $currency->id)->update(['is_base' => false]);
            }

            $currency->update($validated);
            app(\App\Services\TranslationWriteService::class)->syncCurrency($currency, $translations);

            DB::commit();
            \App\Support\TranslationApiHelper::presentCurrencies(collect([$currency]), $request, false);
            return $this->successResponse($currency, api_message('currency_updated_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_update_currency'), 500);
        }
    }

    /**
     * Remove the specified currency.
     */
    public function destroy(Currency $currency)
    {
        // Check if currency is in use
        if ($currency->courses()->exists() || $currency->lessons()->exists() || $currency->purchases()->exists()) {
            return $this->errorResponse(api_message('cannot_delete_currency_that_is_in_use'), 422);
        }

        // Check if it's the default currency
        if ($currency->is_default) {
            return $this->errorResponse(api_message('cannot_delete_the_default_currency'), 422);
        }

        // Check if it's the base currency
        if ($currency->is_base) {
            return $this->errorResponse(api_message('cannot_delete_the_base_currency'), 422);
        }

        DB::beginTransaction();
        try {
            // Delete associated exchange rates
            $currency->fromExchangeRates()->delete();
            $currency->toExchangeRates()->delete();
            
            $currency->delete();

            DB::commit();
            return $this->successResponse(null, api_message('currency_deleted_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return $this->errorResponse(api_message('failed_to_delete_currency'), 500);
        }
    }

    /**
     * Get currencies for frontend.
     */
    public function getForFrontend(Request $request)
    {
        $locale = $request->get('locale', 'en');
        $currencies = Currency::getForFrontend($locale);
        
        return $this->successResponse($currencies, api_message('currencies_retrieved_successfully'));
    }

    /**
     * Get currency settings.
     */
    public function getSettings()
    {
        $settings = CurrencySetting::getForFrontend();
        return $this->successResponse($settings, api_message('currency_settings_retrieved_successfully'));
    }

    /**
     * Update currency settings.
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'multi_currency_enabled' => 'boolean',
            'default_currency_id' => 'nullable|exists:currencies,id',
            'exchange_rate_source' => 'required|in:manual,api',
            'api_provider' => 'nullable|string|max:50',
            'api_key' => 'nullable|string|max:255',
            'update_interval_hours' => 'integer|min:1|max:168', // Max 1 week
            'auto_update_enabled' => 'boolean',
        ]);

        // Validate API settings if API source is selected
        if ($validated['exchange_rate_source'] === 'api') {
            if (empty($validated['api_provider'])) {
                return $this->errorResponse(api_message('api_provider_is_required_when_using_api_source'), 422);
            }
        }

        // A blank key means keep the stored secret. The key is never returned to the browser.
        if (!array_key_exists('api_key', $validated) || $validated['api_key'] === null || $validated['api_key'] === '') {
            unset($validated['api_key']);
        }

        CurrencySetting::updateSettings($validated);

        return $this->successResponse(CurrencySetting::getForFrontend(), api_message('currency_settings_updated_successfully'));
    }

    /**
     * Get exchange rates for a currency.
     */
    public function getExchangeRates(Request $request, Currency $currency)
    {
        $rates = ExchangeRate::where(function ($query) use ($currency) {
            $query->where('from_currency_id', $currency->id)
                  ->orWhere('to_currency_id', $currency->id);
        })
        ->with(['fromCurrency', 'toCurrency'])
        ->active()
        ->get();

        return $this->successResponse($rates, api_message('exchange_rates_retrieved_successfully'));
    }

    /**
     * Update exchange rate.
     */
    public function updateExchangeRate(Request $request)
    {
        $validated = $request->validate([
            'from_currency_id' => 'required|exists:currencies,id',
            'to_currency_id' => 'required|exists:currencies,id',
            'rate' => 'required|numeric|min:0',
            'source' => 'required|in:manual,api',
            'api_provider' => 'nullable|string|max:50',
        ]);

        if ($validated['from_currency_id'] === $validated['to_currency_id']) {
            return $this->errorResponse(api_message('from_and_to_currencies_cannot_be_the_same'), 422);
        }

        $exchangeRate = ExchangeRate::getOrCreate(
            $validated['from_currency_id'],
            $validated['to_currency_id'],
            $validated['rate']
        );

        $exchangeRate->update([
            'rate' => $validated['rate'],
            'source' => $validated['source'],
            'api_provider' => $validated['api_provider'] ?? null,
            'last_updated' => now(),
            'is_active' => true,
        ]);

        return $this->successResponse($exchangeRate, api_message('exchange_rate_updated_successfully'));
    }

    /**
     * Update exchange rates from API.
     */
    public function updateRatesFromApi(Request $request, CurrencyExchangeService $exchangeService)
    {
        $force = $request->boolean('force', false);
        $result = $exchangeService->updateRatesFromApi($force);
        
        if ($result['success']) {
            return $this->successResponse($result, api_message('exchange_rates_updated_successfully'));
        } else {
            return $this->errorResponse($result['message'], 400);
        }
    }

    /**
     * Test API connection.
     */
    public function testApiConnection(CurrencyExchangeService $exchangeService)
    {
        $result = $exchangeService->testApiConnection();
        
        if ($result['success']) {
            return $this->successResponse($result, api_message('api_connection_successful'));
        } else {
            return $this->errorResponse($result['message'], 400);
        }
    }

    /**
     * Get available API providers.
     */
    public function getApiProviders()
    {
        $providers = CurrencyExchangeService::getApiProviders();
        return $this->successResponse($providers, api_message('api_providers_retrieved_successfully'));
    }

    /**
     * Convert amount between currencies.
     */
    public function convertAmount(Request $request)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'from_currency_id' => 'required|exists:currencies,id',
            'to_currency_id' => 'required|exists:currencies,id',
        ]);

        $exchangeService = app(CurrencyExchangeService::class);
        $convertedAmount = $exchangeService->convertAmount(
            $validated['amount'],
            $validated['from_currency_id'],
            $validated['to_currency_id']
        );

        if ($convertedAmount === null) {
            return $this->errorResponse(api_message('exchange_rate_not_found'), 404);
        }

        $fromCurrency = Currency::find($validated['from_currency_id']);
        $toCurrency = Currency::find($validated['to_currency_id']);

        return $this->successResponse([
            'original_amount' => $validated['amount'],
            'converted_amount' => $convertedAmount,
            'from_currency' => $fromCurrency,
            'to_currency' => $toCurrency,
            'rate' => $exchangeService->getExchangeRate($validated['from_currency_id'], $validated['to_currency_id'])
        ], api_message('amount_converted_successfully'));
    }
}
