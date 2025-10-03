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
        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->onDelete('cascade');
            $table->text('question');
            $table->text('question_ar')->nullable();
            $table->text('question_en')->nullable();
            $table->enum('type', ['multiple_choice', 'true_false', 'fill_blank', 'essay', 'matching', 'ordering', 'drag_drop'])->default('multiple_choice');
            $table->decimal('points', 5, 2)->default(1.00);
            $table->text('explanation')->nullable();
            $table->text('explanation_ar')->nullable();
            $table->text('explanation_en')->nullable();
            $table->json('media')->nullable(); // Images, videos, audio
            $table->json('settings')->nullable(); // Question-specific settings
            $table->integer('order_index')->default(0);
            $table->boolean('is_required')->default(true);
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['quiz_id', 'order_index']);
            $table->index(['type', 'points']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_questions');
    }
};
