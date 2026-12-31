<?php

namespace Tests\Feature;

use App\Models\Currency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CurrencyApiTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_public_list_keeps_the_envelope_and_omits_admin_translations(): void
    {
        $this->seedCurrencies();

        $response = $this->getJson('/api/currencies')->assertOk();

        $response->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    [
                        'id',
                        'code',
                        'name',
                        'symbol',
                        'position',
                        'decimal_places',
                        'decimal_separator',
                        'thousands_separator',
                        'is_active',
                        'is_default',
                        'is_base',
                        'sort_order',
                        'created_at',
                        'updated_at',
                        'translation' => [
                            'requested_locale',
                            'resolved_locale',
                            'is_fallback',
                            'is_missing',
                            'available_locales',
                            'name',
                            'symbol',
                        ],
                    ],
                ],
            ]);

        $this->assertArrayNotHasKey('translations', $response->json('data.0'));
        $this->assertArrayNotHasKey('data', $response->json('data.0'));

        $frontend = $this->getJson('/api/currencies/frontend')->assertOk();
        $frontend->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => [
                    [
                        'id',
                        'code',
                        'name',
                        'symbol',
                        'position',
                        'decimal_places',
                        'is_default',
                    ],
                ],
            ]);
        $this->assertArrayNotHasKey('data', $frontend->json('data.0'));
    }

    public function test_admin_list_and_show_include_the_translations_map(): void
    {
        $this->seedCurrencies();
        $currency = Currency::query()->where('code', 'USD')->firstOrFail();
        Sanctum::actingAs($this->makeUser('admin'));

        $list = $this->getJson('/api/currencies')->assertOk();
        $this->assertIsArray($list->json('data.0.translations'));
        $this->assertArrayHasKey('ar', $list->json('data.0.translations'));

        $show = $this->getJson('/api/currencies/'.$currency->id)->assertOk();
        $show->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $currency->id)
            ->assertJsonPath('data.code', 'USD');
        $this->assertIsArray($show->json('data.translations'));
        $this->assertArrayHasKey('from_exchange_rates', $show->json('data'));
        $this->assertArrayHasKey('to_exchange_rates', $show->json('data'));
        $this->assertArrayNotHasKey('data', $show->json('data'));
    }

    public function test_admin_can_create_update_and_delete_a_currency(): void
    {
        $this->seedCurrencies();
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/currencies', [
            'code' => 'QAR',
            'translations' => [
                'ar' => ['name' => 'ريال قطري', 'symbol' => 'ر.ق'],
                'en' => ['name' => 'Qatari Riyal', 'symbol' => 'QR'],
            ],
            'position' => 'after',
            'decimal_places' => 2,
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.code', 'QAR')
            ->assertJsonPath('data.name', 'ريال قطري')
            ->assertJsonPath('data.symbol', 'ر.ق')
            ->assertJsonPath('data.position', 'after');

        $id = $created->json('data.id');
        $this->assertIsArray($created->json('data.translations'));
        $this->assertArrayNotHasKey('data', $created->json('data'));

        $this->putJson("/api/currencies/{$id}", [
            'translations' => [
                'ar' => ['name' => 'محدث', 'symbol' => 'ر.ق'],
                'en' => ['name' => 'Updated', 'symbol' => 'QR'],
            ],
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'محدث')
            ->assertJsonPath('data.is_active', false);

        $this->deleteJson("/api/currencies/{$id}")
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', null);
        $this->assertNull(Currency::find($id));
    }

    public function test_creating_a_default_currency_unsets_the_previous_default(): void
    {
        $this->seedCurrencies();
        $previous = Currency::query()->where('is_default', true)->firstOrFail();
        Sanctum::actingAs($this->makeUser('admin'));

        $created = $this->postJson('/api/currencies', [
            'code' => 'KWD',
            'translations' => [
                'ar' => ['name' => 'دينار كويتي', 'symbol' => 'د.ك'],
                'en' => ['name' => 'Kuwaiti Dinar', 'symbol' => 'KD'],
            ],
            'position' => 'after',
            'is_default' => true,
        ])->assertCreated();

        $this->assertTrue((bool) $created->json('data.is_default'));
        $this->assertFalse($previous->fresh()->is_default);
        $this->assertSame(1, Currency::query()->where('is_default', true)->count());
    }

    public function test_delete_rejects_default_base_and_in_use_currencies(): void
    {
        $this->seedCurrencies();
        $usd = Currency::query()->where('code', 'USD')->firstOrFail();
        $eur = Currency::query()->where('code', 'EUR')->firstOrFail();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->deleteJson('/api/currencies/'.$usd->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Currency::find($usd->id));

        $this->putJson('/api/currencies/'.$eur->id, ['is_base' => true])->assertOk();
        $this->assertTrue($eur->fresh()->is_base);
        $this->assertFalse($usd->fresh()->is_base);

        $this->deleteJson('/api/currencies/'.$eur->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Currency::find($eur->id));

        $inUse = Currency::query()->where('code', 'GBP')->firstOrFail();
        $this->makeCourse($this->makeUser('teacher'), ['currency_id' => $inUse->id]);

        $this->deleteJson('/api/currencies/'.$inUse->id)
            ->assertStatus(422)
            ->assertJsonPath('success', false);
        $this->assertNotNull(Currency::find($inUse->id));
    }

    public function test_teacher_cannot_write_currencies(): void
    {
        $this->seedCurrencies();
        $currency = Currency::query()->where('code', 'EUR')->firstOrFail();
        Sanctum::actingAs($this->makeUser('teacher'));

        $this->postJson('/api/currencies', [
            'code' => 'QAR',
            'translations' => [
                'ar' => ['name' => 'ريال', 'symbol' => 'ر'],
            ],
            'position' => 'after',
        ])->assertForbidden();
        $this->putJson('/api/currencies/'.$currency->id, [
            'is_active' => false,
        ])->assertForbidden();
        $this->deleteJson('/api/currencies/'.$currency->id)->assertForbidden();
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->getJson('/api/currencies?is_active=maybe')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');
        $this->getJson('/api/currencies?search='.str_repeat('a', 256))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }

    public function test_create_rejects_legacy_name_fields(): void
    {
        $this->seedCurrencies();
        Sanctum::actingAs($this->makeUser('admin'));

        $this->postJson('/api/currencies', [
            'code' => 'QAR',
            'name' => 'Qatari Riyal',
            'symbol' => 'QR',
            'position' => 'after',
            'translations' => [
                'ar' => ['name' => 'ريال قطري', 'symbol' => 'ر.ق'],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'symbol']);
    }

    private function seedCurrencies(): void
    {
        $this->seedWorld();
        $this->seed(\Database\Seeders\CurrencySeeder::class);
    }
}
