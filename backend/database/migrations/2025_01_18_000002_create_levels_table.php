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
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "Class 1", "Level 1", "Grade 1"
            $table->string('name_ar')->nullable(); // Arabic name
            $table->string('name_en')->nullable(); // English name
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->onDelete('cascade');
            $table->integer('level_number')->default(1); // 1, 2, 3, 4, 5, 6 for Primary; 1, 2, 3 for Prep/Secondary
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            
            // Add unique constraint to prevent duplicate levels within the same stage
            $table->unique(['educational_stage_id', 'level_number'], 'unique_stage_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('levels');
    }
};
