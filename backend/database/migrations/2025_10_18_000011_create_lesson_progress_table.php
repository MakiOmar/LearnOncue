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
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('lesson_id')->constrained('lessons')->onDelete('cascade');
            $table->enum('status', ['not_started', 'in_progress', 'completed'])->default('not_started');
            $table->decimal('progress_percentage', 5, 2)->default(0.00);
            $table->integer('time_spent_seconds')->default(0);
            $table->integer('watch_time_seconds')->default(0); // For video/audio content
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->json('progress_data')->nullable(); // Detailed progress tracking
            $table->json('notes')->nullable(); // User notes
            $table->timestamps();
            
            // Unique constraint to prevent duplicate progress records
            $table->unique(['user_id', 'lesson_id']);
            
            // Indexes for better performance
            $table->index(['user_id', 'status']);
            $table->index(['lesson_id', 'status']);
            $table->index(['progress_percentage']);
            $table->index(['completed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_progress');
    }
};
