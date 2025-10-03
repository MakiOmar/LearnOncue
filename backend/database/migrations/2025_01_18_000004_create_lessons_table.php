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
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->string('title_en')->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('slug')->unique();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->enum('type', ['text', 'video', 'live', 'audio', 'document', 'interactive', 'assignment'])->default('text');
            $table->text('content')->nullable();
            $table->text('video_url')->nullable();
            $table->text('audio_url')->nullable();
            $table->text('document_url')->nullable();
            $table->text('interactive_content')->nullable();
            $table->json('attachments')->nullable();
            $table->integer('duration_minutes')->default(0);
            $table->integer('order_index')->default(0);
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->boolean('is_preview')->default(false);
            $table->boolean('is_free')->default(false);
            $table->decimal('price', 10, 2)->default(0);
            $table->text('thumbnail')->nullable();
            $table->json('learning_objectives')->nullable();
            $table->json('resources')->nullable();
            $table->timestamp('scheduled_at')->nullable(); // For live lessons
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['course_id', 'order_index']);
            $table->index(['course_id', 'status']);
            $table->index(['type', 'status']);
            $table->index(['is_preview', 'is_free']);
            $table->index(['scheduled_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lessons');
    }
};
