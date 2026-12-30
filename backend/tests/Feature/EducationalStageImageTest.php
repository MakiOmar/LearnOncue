<?php

namespace Tests\Feature;

use App\Models\EducationalStage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class EducationalStageImageTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        Sanctum::actingAs($this->makeUser('admin'));
    }

    public function test_public_stage_list_includes_image_url(): void
    {
        $stage = EducationalStage::query()->firstOrFail();
        $stage->update(['image_url' => null]);

        $payload = $this->getJson('/api/educational-stages?locale=ar')
            ->assertOk()
            ->json('data');

        $row = collect($payload)->firstWhere('id', $stage->id);
        $this->assertIsArray($row);
        $this->assertArrayHasKey('image_url', $row);
        $this->assertNull($row['image_url']);
        $this->assertArrayHasKey('name', $row);
    }

    public function test_stage_image_url_can_be_set_and_cleared(): void
    {
        $stage = EducationalStage::query()->firstOrFail();

        $url = 'https://cdn.example.test/stage-primary.jpg';

        $this->putJson("/api/educational-stages/{$stage->id}", [
            'image_url' => $url,
        ])->assertOk()->assertJsonPath('data.image_url', $url);

        $this->putJson("/api/educational-stages/{$stage->id}", [
            'image_url' => '',
        ])->assertOk()->assertJsonPath('data.image_url', null);

        $this->assertNull($stage->fresh()->image_url);
    }

    public function test_homepage_stage_markup_omits_img_without_image_url(): void
    {
        $stage = EducationalStage::query()->firstOrFail();
        $stage->update(['image_url' => null]);

        $component = file_get_contents(dirname(__DIR__, 3).'/public-website/components/homepage/HomepageStagesSection.vue');
        $this->assertIsString($component);
        $this->assertStringContainsString('v-if="stage.image_url"', $component);
        $this->assertStringNotContainsString('src=""', $component);
    }
}