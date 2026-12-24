<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\CurrencySetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CurrencySettingsTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    public function test_settings_payload_exposes_default_id_and_hides_api_key(): void
    {
        $admin = $this->makeUser('admin');
        $currency = Currency::query()->create([
            'code' => 'USD',
            'name' => 'US Dollar',
            'name_ar' => 'دولار',
            'symbol' => '$',
            'position' => 'before',
            'is_active' => true,
        ]);

        CurrencySetting::updateSettings([
            'multi_currency_enabled' => true,
            'default_currency_id' => $currency->id,
            'exchange_rate_source' => 'api',
            'api_provider' => 'exchangerate-api',
            'api_key' => 'secret-key',
            'update_interval_hours' => 12,
            'auto_update_enabled' => true,
        ]);

        Sanctum::actingAs($admin);

        $this->getJson('/api/currencies/settings')
            ->assertOk()
            ->assertJsonPath('data.default_currency_id', $currency->id)
            ->assertJsonPath('data.api_provider', 'exchangerate-api')
            ->assertJsonPath('data.api_key_set', true)
            ->assertJsonMissingPath('data.api_key');
    }

    public function test_blank_api_key_keeps_the_stored_secret(): void
    {
        $admin = $this->makeUser('admin');
        CurrencySetting::updateSettings([
            'exchange_rate_source' => 'api',
            'api_provider' => 'fixer.io',
            'api_key' => 'keep-me',
        ]);

        Sanctum::actingAs($admin);

        $this->putJson('/api/currencies/settings', [
            'multi_currency_enabled' => true,
            'exchange_rate_source' => 'api',
            'api_provider' => 'fixer.io',
            'api_key' => '',
            'update_interval_hours' => 24,
            'auto_update_enabled' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.api_key_set', true)
            ->assertJsonMissingPath('data.api_key');

        $this->assertSame('keep-me', CurrencySetting::getSettings()->fresh()->api_key);

        $this->getJson('/api/currencies/api-providers')
            ->assertOk()
            ->assertJsonPath('data.exchangerate-api', 'ExchangeRate-API');
    }
}
