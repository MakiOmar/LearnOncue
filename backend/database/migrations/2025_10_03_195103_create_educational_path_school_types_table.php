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
        Schema::create('educational_path_school_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('educational_path_id')->constrained('educational_paths')->onDelete('cascade');
            $table->foreignId('school_type_id')->constrained('school_types')->onDelete('cascade');
            $table->boolean('is_required')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['educational_path_id', 'school_type_id'], 'path_school_type_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('educational_path_school_types');
    }
};