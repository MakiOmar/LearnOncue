<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\SiteLanguage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class LanguageCurrencyTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_default_language_is_protected_and_admins_see_inactive_languages(): void
    {
        $default = SiteLanguage::getDefault();
        $inactive = SiteLanguage::create(['code' => 'fr', 'name' => 'French', 'native_name' => 'Français', 'is_active' => false]);

        $public = collect($this->getJson('/api/languages?all=1')->assertOk()->json('data'))->pluck('code');
        $this->assertFalse($public->contains('fr'));

        Sanctum::actingAs($this->makeUser('admin'));
        $all = collect($this->getJson('/api/languages?all=1')->assertOk()->json('data'))->keyBy('code');
        $this->assertTrue($all->has('fr'));
        $this->assertArrayHasKey('courses_count', $all['fr']);

        $this->deleteJson("/api/languages/{$default->id}")->assertStatus(422)->assertJsonValidationErrors('is_default');
        $this->putJson("/api/languages/{$default->id}", ['is_active' => false])->assertStatus(422);
        $this->putJson("/api/languages/{$default->id}", ['is_default' => false])->assertStatus(422);

        $this->putJson("/api/languages/{$inactive->id}", ['is_default' => true])->assertOk();
        $this->assertTrue($inactive->fresh()->is_active);
        $this->assertFalse($default->fresh()->is_default);
    }

    public function test_manual_exchange_rate_can_be_saved(): void
    {
        Sanctum::actingAs($this->makeUser('admin'));
        $from = Currency::firstOrCreate(['code' => 'EGP'], ['name' => 'Pound', 'name_ar' => 'جنيه', 'symbol' => 'E£']);
        $to = Currency::firstOrCreate(['code' => 'USD'], ['name' => 'Dollar', 'name_ar' => 'دولار', 'symbol' => '$']);

        $this->postJson('/api/currencies/exchange-rates', [
            'from_currency_id' => $from->id,
            'to_currency_id' => $to->id,
            'rate' => 0.02,
            'source' => 'manual',
        ])->assertOk();

        $this->getJson("/api/currencies/{$from->id}/exchange-rates")->assertOk()->assertJsonCount(1, 'data');
    }
}
