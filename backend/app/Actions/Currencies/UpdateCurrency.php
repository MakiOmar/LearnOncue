<?php

namespace App\Actions\Currencies;

use App\Models\Currency;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class UpdateCurrency
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(Currency $currency, array $validated): Currency
    {
        $nested = NestedTranslations::pull($validated);

        return DB::transaction(function () use ($currency, $validated, $nested) {
            if (isset($validated['is_default']) && $validated['is_default']) {
                Currency::where('is_default', true)->where('id', '!=', $currency->id)->update(['is_default' => false]);
            }

            if (isset($validated['is_base']) && $validated['is_base']) {
                Currency::where('is_base', true)->where('id', '!=', $currency->id)->update(['is_base' => false]);
            }

            $currency->update($validated);
            $this->translations->syncCurrency($currency, $nested);

            return $currency;
        });
    }
}
