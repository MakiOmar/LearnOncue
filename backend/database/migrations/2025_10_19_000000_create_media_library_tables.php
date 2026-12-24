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
        // Media Folders (like WordPress categories/folders)
        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('parent_id')->nullable()->constrained('media_folders')->onDelete('cascade');
            $table->text('description')->nullable();
            $table->integer('media_count')->default(0);
            $table->integer('order')->default(0);
            $table->timestamps();
            
            $table->index(['parent_id', 'order']);
        });

        // Media Library (WordPress-style media management)
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            
            // File Information
            $table->string('title');
            $table->string('filename');
            $table->string('original_filename');
            $table->string('file_path');
            $table->string('disk')->default('public'); // local, s3, etc.
            $table->string('mime_type');
            $table->enum('type', ['image', 'video', 'audio', 'document', 'archive', 'other']);
            $table->bigInteger('file_size'); // in bytes
            
            // Media Details
            $table->text('alt_text')->nullable();
            $table->text('caption')->nullable();
            $table->text('description')->nullable();
            
            // Image/Video Specific
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->integer('duration')->nullable(); // for video/audio in seconds
            $table->string('thumbnail_path')->nullable();
            
            // Organization
            $table->foreignId('folder_id')->nullable()->constrained('media_folders')->onDelete('set null');
            $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
            
            // URLs (for different sizes)
            $table->json('sizes')->nullable(); // thumbnail, medium, large, full
            $table->json('metadata')->nullable(); // EXIF, etc.
            
            // Usage Tracking
            $table->integer('usage_count')->default(0);
            $table->timestamp('last_used_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            // Indexes
            $table->index('type');
            $table->index('mime_type');
            $table->index('uploaded_by');
            $table->index('folder_id');
            $table->index('created_at');
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->fullText(['title', 'alt_text', 'caption', 'description', 'original_filename'], 'media_search_fulltext');
            }
        });

        // Media Usage (Track where media is used)
        Schema::create('media_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->constrained()->onDelete('cascade');
            $table->morphs('usable'); // course, content, user, etc.
            $table->string('field_name')->nullable(); // thumbnail, video, gallery, etc.
            $table->integer('order')->default(0);
            $table->timestamps();
            
            $table->index('media_id');
        });

        // Media Tags (for better organization)
        Schema::create('media_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->integer('usage_count')->default(0);
            $table->timestamps();
        });

        // Media Tag Pivot
        Schema::create('media_tag_pivot', function (Blueprint $table) {
            $table->foreignId('media_id')->constrained()->onDelete('cascade');
            $table->foreignId('media_tag_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            $table->primary(['media_id', 'media_tag_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_tag_pivot');
        Schema::dropIfExists('media_tags');
        Schema::dropIfExists('media_usage');
        Schema::dropIfExists('media');
        Schema::dropIfExists('media_folders');
    }
};

