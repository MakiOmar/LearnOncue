<?php

namespace App\Actions\Currencies;

use App\Models\Currency;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class CreateCurrency
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(array $validated): Currency
    {
        $nested = NestedTranslations::pull($validated);
        $validated['name'] = NestedTranslations::defaultText($nested, 'name');
        $validated['symbol'] = NestedTranslations::defaultText($nested, 'symbol');

        return DB::transaction(function () use ($validated, $nested) {
            if ($validated['is_default'] ?? false) {
                Currency::where('is_default', true)->update(['is_default' => false]);
            }

            if ($validated['is_base'] ?? false) {
                Currency::where('is_base', true)->update(['is_base' => false]);
            }

            $currency = Currency::create($validated);
            $this->translations->syncCurrency($currency, $nested);

            return $currency;
        });
    }
}
