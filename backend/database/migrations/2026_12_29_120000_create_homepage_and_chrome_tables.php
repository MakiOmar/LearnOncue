<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('layout_regions', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('layout_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layout_region_id')->constrained('layout_regions')->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('style')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['layout_region_id', 'is_active'], 'layout_variants_region_active_idx');
        });

        Schema::create('layout_variant_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layout_variant_id')->constrained('layout_variants')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('tagline')->nullable();
            $table->text('footer_line')->nullable();
            $table->timestamps();

            $table->unique(['layout_variant_id', 'locale'], 'layout_variant_trans_variant_locale_uq');
            $table->index('locale', 'layout_variant_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });

        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->string('target_type', 32);
            $table->string('target_ref')->nullable();
            $table->string('custom_url', 2048)->nullable();
            $table->string('icon')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['menu_id', 'sort_order'], 'menu_items_menu_sort_idx');
        });

        Schema::create('menu_item_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('label')->nullable();
            $table->timestamps();

            $table->unique(['menu_item_id', 'locale'], 'menu_item_trans_item_locale_uq');
            $table->index('locale', 'menu_item_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });

        Schema::create('homepage_sections', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('type', 64);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['type', 'sort_order'], 'homepage_sections_type_sort_idx');
        });

        Schema::create('homepage_section_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homepage_section_id')->constrained('homepage_sections')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('eyebrow')->nullable();
            $table->string('badge')->nullable();
            $table->text('body')->nullable();
            $table->string('primary_button_label')->nullable();
            $table->string('secondary_button_label')->nullable();
            $table->timestamps();

            $table->unique(['homepage_section_id', 'locale'], 'homepage_section_trans_section_locale_uq');
            $table->index('locale', 'homepage_section_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });

        Schema::create('homepage_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homepage_section_id')->constrained('homepage_sections')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->string('image_url', 2048)->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->string('icon')->nullable();
            $table->json('config')->nullable();
            $table->timestamps();

            $table->index(['homepage_section_id', 'sort_order'], 'homepage_items_section_sort_idx');
        });

        Schema::create('homepage_item_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('homepage_item_id')->constrained('homepage_items')->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->string('label')->nullable();
            $table->timestamps();

            $table->unique(['homepage_item_id', 'locale'], 'homepage_item_trans_item_locale_uq');
            $table->index('locale', 'homepage_item_trans_locale_idx');
            $table->foreign('locale')->references('code')->on('site_languages')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_item_translations');
        Schema::dropIfExists('homepage_items');
        Schema::dropIfExists('homepage_section_translations');
        Schema::dropIfExists('homepage_sections');
        Schema::dropIfExists('menu_item_translations');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('layout_variant_translations');
        Schema::dropIfExists('layout_variants');
        Schema::dropIfExists('layout_regions');
    }
};