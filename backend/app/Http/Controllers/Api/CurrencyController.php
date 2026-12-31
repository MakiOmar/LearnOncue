<?php

namespace App\Http\Controllers\Api;

use App\Actions\Currencies\CreateCurrency;
use App\Actions\Currencies\DeleteCurrency;
use App\Actions\Currencies\UpdateCurrency;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCurrencyRequest;
use App\Http\Requests\UpdateCurrencyRequest;
use App\Http\Resources\CurrencyResource;
use App\Models\Currency;
use App\Models\CurrencySetting;
use App\Models\ExchangeRate;
use App\Services\CurrencyExchangeService;
use App\Support\LocaleListing;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CurrencyController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CreateCurrency $createCurrency,
        private readonly UpdateCurrency $updateCurrency,
        private readonly DeleteCurrency $deleteCurrency,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->validate([
                'is_active' => 'sometimes|boolean',
                'search' => 'sometimes|nullable|string|max:255',
            ]);

            $query = Currency::query();

            if (array_key_exists('is_active', $filters)) {
                $query->where('is_active', $request->boolean('is_active'));
            }

            if (array_key_exists('search', $filters) && $filters['search'] !== null) {
                $search = (string) $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', '%'.$search.'%');
                    $q->orWhere(function ($translated) use ($search) {
                        LocaleListing::searchTranslation($translated, 'name', $search);
                    });
                });
            }

            LocaleListing::constrainReference($query);
            $currencies = $query->ordered()->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentCurrencies($currencies, $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('currencies_retrieved_successfully'),
                'data' => CurrencyResource::collection($currencies)->resolve(),
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('failed_to_retrieve_currencies'),
            ], 500);
        }
    }

    public function store(StoreCurrencyRequest $request): JsonResponse
    {
        try {
            $currency = $this->createCurrency->handle($request->validated());
            TranslationApiHelper::presentCurrencies(collect([$currency]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('currency_created_successfully'),
                'data' => (new CurrencyResource($currency))->resolve(),
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return $this->errorResponse(api_message('failed_to_create_currency'), 500);
        }
    }

    public function show(Request $request, Currency $currency): JsonResponse
    {
        try {
            $currency->load(['fromExchangeRates.toCurrency', 'toExchangeRates.fromCurrency']);
            TranslationApiHelper::presentCurrencies(collect([$currency]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('currency_retrieved_successfully'),
                'data' => (new CurrencyResource($currency))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('failed_to_retrieve_currency'),
            ], 500);
        }
    }

    public function update(UpdateCurrencyRequest $request, Currency $currency): JsonResponse
    {
        try {
            $currency = $this->updateCurrency->handle($currency, $request->validated());
            TranslationApiHelper::presentCurrencies(collect([$currency]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('currency_updated_successfully'),
                'data' => (new CurrencyResource($currency))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return $this->errorResponse(api_message('failed_to_update_currency'), 500);
        }
    }

    public function destroy(Currency $currency): JsonResponse
    {
        $this->authorize('delete', $currency);

        try {
            $blocked = $this->deleteCurrency->handle($currency);

            if ($blocked === 'in_use') {
                return $this->errorResponse(api_message('cannot_delete_currency_that_is_in_use'), 422);
            }

            if ($blocked === 'default') {
                return $this->errorResponse(api_message('cannot_delete_the_default_currency'), 422);
            }

            if ($blocked === 'base') {
                return $this->errorResponse(api_message('cannot_delete_the_base_currency'), 422);
            }

            return $this->successResponse(null, api_message('currency_deleted_successfully'));
        } catch (\Exception $e) {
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
        if (! array_key_exists('api_key', $validated) || $validated['api_key'] === null || $validated['api_key'] === '') {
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
            'rate' => $exchangeService->getExchangeRate($validated['from_currency_id'], $validated['to_currency_id']),
        ], api_message('amount_converted_successfully'));
    }
}
