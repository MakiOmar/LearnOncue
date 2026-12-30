<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Currency;
use App\Models\CurrencySetting;
use Database\Seeders\Concerns\WritesSeedTranslations;

class CurrencySeeder extends Seeder
{
    use WritesSeedTranslations;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create default currencies
        $currencies = [
            [
                'code' => 'USD',
                'name' => 'US Dollar',
                'name_ar' => 'الدولار الأمريكي',
                'symbol' => '$',
                'symbol_ar' => '$',
                'position' => 'before',
                'decimal_places' => 2,
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'is_active' => true,
                'is_default' => true,
                'is_base' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'EUR',
                'name' => 'Euro',
                'name_ar' => 'اليورو',
                'symbol' => '€',
                'symbol_ar' => '€',
                'position' => 'after',
                'decimal_places' => 2,
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'is_active' => true,
                'is_default' => false,
                'is_base' => false,
                'sort_order' => 2,
            ],
            [
                'code' => 'GBP',
                'name' => 'British Pound',
                'name_ar' => 'الجنيه الإسترليني',
                'symbol' => '£',
                'symbol_ar' => '£',
                'position' => 'before',
                'decimal_places' => 2,
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'is_active' => true,
                'is_default' => false,
                'is_base' => false,
                'sort_order' => 3,
            ],
            [
                'code' => 'EGP',
                'name' => 'Egyptian Pound',
                'name_ar' => 'الجنيه المصري',
                'symbol' => 'E£',
                'symbol_ar' => 'ج.م',
                'position' => 'after',
                'decimal_places' => 2,
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'is_active' => true,
                'is_default' => false,
                'is_base' => false,
                'sort_order' => 4,
            ],
            [
                'code' => 'SAR',
                'name' => 'Saudi Riyal',
                'name_ar' => 'الريال السعودي',
                'symbol' => 'SR',
                'symbol_ar' => 'ر.س',
                'position' => 'after',
                'decimal_places' => 2,
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'is_active' => true,
                'is_default' => false,
                'is_base' => false,
                'sort_order' => 5,
            ],
            [
                'code' => 'AED',
                'name' => 'UAE Dirham',
                'name_ar' => 'الدرهم الإماراتي',
                'symbol' => 'AED',
                'symbol_ar' => 'د.إ',
                'position' => 'after',
                'decimal_places' => 2,
                'decimal_separator' => '.',
                'thousands_separator' => ',',
                'is_active' => true,
                'is_default' => false,
                'is_base' => false,
                'sort_order' => 6,
            ],
        ];

        foreach ($currencies as $currencyData) {
            $arabicName = $currencyData['name_ar'];
            $arabicSymbol = $currencyData['symbol_ar'];
            unset($currencyData['name_ar'], $currencyData['symbol_ar']);
            $englishName = $currencyData['name'];
            $englishSymbol = $currencyData['symbol'];
            $currencyData['name'] = $arabicName;
            $currencyData['symbol'] = $arabicSymbol;
            $currency = Currency::firstOrCreate(
                ['code' => $currencyData['code']],
                $currencyData
            );
            $this->writeSeedTranslations(
                $currency,
                ['name' => $arabicName, 'symbol' => $arabicSymbol],
                ['name' => $englishName, 'symbol' => $englishSymbol],
            );
        }

        // Create default currency settings
        CurrencySetting::firstOrCreate(
            ['id' => 1],
            [
                'multi_currency_enabled' => false,
                'default_currency_id' => Currency::where('code', 'USD')->first()?->id,
                'exchange_rate_source' => 'manual',
                'api_provider' => null,
                'api_key' => null,
                'update_interval_hours' => 24,
                'auto_update_enabled' => false,
            ]
        );
    }
}
