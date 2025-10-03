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
        Schema::create('quiz_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('quiz_questions')->onDelete('cascade');
            $table->text('option_text');
            $table->text('option_text_ar')->nullable();
            $table->text('option_text_en')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->decimal('points', 5, 2)->default(0.00);
            $table->text('explanation')->nullable();
            $table->text('explanation_ar')->nullable();
            $table->text('explanation_en')->nullable();
            $table->json('media')->nullable(); // Images, videos, audio
            $table->integer('order_index')->default(0);
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['question_id', 'order_index']);
            $table->index(['is_correct', 'points']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_options');
    }
};
