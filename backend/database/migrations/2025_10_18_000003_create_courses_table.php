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
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_ar')->nullable();
            $table->string('title_en')->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->text('description_en')->nullable();
            $table->string('slug')->unique();
            $table->text('thumbnail')->nullable();
            $table->text('cover_image')->nullable();
            $table->foreignId('instructor_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('educational_stage_id')->constrained('educational_stages')->onDelete('cascade');
            $table->foreignId('school_type_id')->constrained('school_types')->onDelete('cascade');
            $table->foreignId('level_id')->constrained('levels')->onDelete('cascade');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->string('language_code', 5)->default('ar');
            $table->foreign('language_code')->references('code')->on('site_languages')->onDelete('restrict');
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->enum('pricing_type', ['free', 'paid', 'subscription'])->default('free');
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->integer('duration_hours')->default(0);
            $table->integer('lessons_count')->default(0);
            $table->integer('students_count')->default(0);
            $table->decimal('rating', 3, 2)->default(0);
            $table->integer('reviews_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_certificate_available')->default(false);
            $table->text('certificate_template')->nullable();
            $table->json('tags')->nullable();
            $table->json('prerequisites')->nullable();
            $table->json('learning_objectives')->nullable();
            $table->json('faqs')->nullable();
            $table->json('target_audience')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['status', 'published_at']);
            $table->index(['instructor_id', 'status']);
            $table->index(['educational_stage_id', 'level_id', 'subject_id']);
            $table->index(['pricing_type', 'price']);
            $table->index(['is_featured', 'status']);
            $table->index('language_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
