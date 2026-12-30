<?php

namespace Tests\Unit;

use App\Models\CourseTranslation;
use App\Models\EducationalStageTranslation;
use App\Services\TranslationResolver;
use App\Support\TranslationCompleteness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class TranslationResolverTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    private TranslationResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedWorld();
        $this->resolver = app(TranslationResolver::class);
    }

    public function test_learning_content_does_not_fall_back_to_course_instructional_locale(): void
    {
        $rows = new Collection([
            new CourseTranslation(['locale' => 'ar', 'title' => 'عربي', 'description' => null]),
        ]);

        $result = $this->resolver->resolve(
            $rows,
            TranslationCompleteness::ENTITY_COURSE,
            'en',
            'ar',
            ['title', 'description'],
            forPublic: true,
        );

        $this->assertTrue($result->isMissing);
        $this->assertFalse($result->isFallback);
        $this->assertNull($result->resolvedLocale);
    }

    public function test_reference_entity_does_not_fall_back_to_deployment_default(): void
    {
        $rows = new Collection([
            new EducationalStageTranslation(['locale' => 'ar', 'name' => 'ابتدائي', 'description' => null]),
        ]);

        $result = $this->resolver->resolve(
            $rows,
            TranslationCompleteness::ENTITY_EDUCATIONAL_STAGE,
            'en',
            $this->resolver->referenceFallbackLocale(),
            ['name', 'description'],
            forPublic: true,
        );

        $this->assertTrue($result->isMissing);
        $this->assertNull($result->resolvedLocale);
        $this->assertFalse($result->isFallback);
    }

    public function test_incomplete_rows_are_not_served_publicly(): void
    {
        $rows = new Collection([
            new CourseTranslation(['locale' => 'en', 'title' => '   ', 'description' => null]),
            new CourseTranslation(['locale' => 'ar', 'title' => 'صالح', 'description' => null]),
        ]);

        $result = $this->resolver->resolve(
            $rows,
            TranslationCompleteness::ENTITY_COURSE,
            'en',
            'ar',
            ['title', 'description'],
            forPublic: true,
        );

        $this->assertTrue($result->isMissing);
        $this->assertNull($result->resolvedLocale);
        $this->assertSame(['ar'], $result->availableLocales);
    }

    public function test_admin_exact_locale_does_not_substitute_fallback(): void
    {
        $rows = new Collection([
            new CourseTranslation(['locale' => 'ar', 'title' => 'عربي', 'description' => null]),
        ]);

        $result = $this->resolver->resolve(
            $rows,
            TranslationCompleteness::ENTITY_COURSE,
            'en',
            'ar',
            ['title', 'description'],
            forPublic: false,
            adminExactLocale: true,
        );

        $this->assertTrue($result->isMissing);
        $this->assertNull($result->resolvedLocale);
        $this->assertSame([], $result->fields);
    }

    public function test_resolver_never_mixes_fields_from_different_locales(): void
    {
        $rows = new Collection([
            new CourseTranslation(['locale' => 'en', 'title' => 'English', 'description' => 'EN desc']),
            new CourseTranslation(['locale' => 'ar', 'title' => 'عربي', 'description' => null]),
        ]);

        $result = $this->resolver->resolve(
            $rows,
            TranslationCompleteness::ENTITY_COURSE,
            'en',
            'ar',
            ['title', 'description'],
            forPublic: true,
        );

        $this->assertSame('en', $result->resolvedLocale);
        $this->assertSame('English', $result->fields['title']);
        $this->assertSame('EN desc', $result->fields['description']);
    }
}