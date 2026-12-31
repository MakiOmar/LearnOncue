<?php

namespace App\Actions\Currencies;

use App\Models\Currency;
use Illuminate\Support\Facades\DB;

class DeleteCurrency
{
    public function handle(Currency $currency): ?string
    {
        return DB::transaction(function () use ($currency) {
            if ($currency->courses()->exists() || $currency->lessons()->exists() || $currency->purchases()->exists()) {
                return 'in_use';
            }

            if ($currency->is_default) {
                return 'default';
            }

            if ($currency->is_base) {
                return 'base';
            }

            $currency->fromExchangeRates()->delete();
            $currency->toExchangeRates()->delete();
            $currency->delete();

            return null;
        });
    }
}
