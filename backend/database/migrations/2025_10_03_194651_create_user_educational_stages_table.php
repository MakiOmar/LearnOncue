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
        Schema::create('user_educational_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->onDelete('cascade');
            $table->boolean('is_current')->default(false);
            $table->boolean('is_teaching')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'educational_stage_id'], 'user_stage_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_educational_stages');
    }
};