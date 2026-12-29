<?php

namespace Tests\Feature;

use App\Models\Currency;
use App\Models\CurrencySetting;
use App\Services\CourseCurrencyResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class CourseCurrencyResolverTest extends TestCase
{
    use RefreshDatabase;
    use LmsWorld;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
    }

    public function test_course_without_currency_id_resolves_site_default_on_public_slug_api(): void
    {
        CourseCurrencyResolver::flushMemo();

        $egp = Currency::query()->create([
            'code' => 'EGP',
            'name' => 'Egyptian Pound',
            'symbol' => 'ج.م',
            'position' => 'after',
            'decimal_places' => 2,
            'is_active' => true,
            'is_default' => true,
        ]);

        CurrencySetting::updateSettings([
            'default_currency_id' => $egp->id,
        ]);

        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'pricing_type' => 'paid',
            'price' => 450,
            'currency_id' => null,
            'slug' => 'paid-course-currency-test',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->getJson('/api/courses/slug/'.$course->slug.'?locale=ar')
            ->assertOk()
            ->assertJsonPath('data.currency.code', 'EGP')
            ->assertJsonPath('data.currency.symbol', 'ج.م');
    }

    public function test_course_with_currency_id_keeps_its_currency(): void
    {
        CourseCurrencyResolver::flushMemo();

        $egp = Currency::query()->create([
            'code' => 'EGP',
            'name' => 'Egyptian Pound',
            'symbol' => 'ج.م',
            'position' => 'after',
            'decimal_places' => 2,
            'is_active' => true,
            'is_default' => true,
        ]);

        $usd = Currency::query()->create([
            'code' => 'USD',
            'name' => 'US Dollar',
            'symbol' => '$',
            'position' => 'before',
            'decimal_places' => 2,
            'is_active' => true,
        ]);

        CurrencySetting::updateSettings([
            'default_currency_id' => $egp->id,
        ]);

        $teacher = $this->makeUser('teacher');
        $course = $this->makeCourse($teacher, [
            'pricing_type' => 'paid',
            'price' => 99,
            'currency_id' => $usd->id,
            'slug' => 'usd-priced-course',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->getJson('/api/courses/slug/'.$course->slug)
            ->assertOk()
            ->assertJsonPath('data.currency.code', 'USD');
    }
}