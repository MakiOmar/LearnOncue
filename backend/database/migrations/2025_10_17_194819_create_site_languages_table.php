<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_languages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 5)->unique(); // e.g., 'ar', 'en', 'fr'
            $table->string('name'); // e.g., 'Arabic', 'English', 'French'
            $table->string('native_name'); // e.g., 'العربية', 'English', 'Français'
            $table->string('flag')->nullable(); // Flag emoji or image path
            $table->boolean('is_rtl')->default(false); // Right-to-left languages
            $table->boolean('is_active')->default(true); // Available for selection
            $table->boolean('is_default')->default(false); // Default language
            $table->integer('sort_order')->default(0); // Display order
            $table->timestamps();
        });

        // Insert default languages
        DB::table('site_languages')->insert([
            [
                'code' => 'ar',
                'name' => 'Arabic',
                'native_name' => 'العربية',
                'flag' => '🇸🇦',
                'is_rtl' => true,
                'is_active' => true,
                'is_default' => true,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'en',
                'name' => 'English',
                'native_name' => 'English',
                'flag' => '🇺🇸',
                'is_rtl' => false,
                'is_active' => true,
                'is_default' => false,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_languages');
    }
};