<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE lessons MODIFY COLUMN type ENUM('text', 'video', 'live', 'audio', 'document', 'interactive', 'assignment', 'quiz', 'file') DEFAULT 'text'");
        }
        
        // Add is_published column if it doesn't exist
        if (!Schema::hasColumn('lessons', 'is_published')) {
            Schema::table('lessons', function (Blueprint $table) {
                $table->boolean('is_published')->default(false)->after('status');
            });
        }
        
        // Add file_url column if it doesn't exist
        if (!Schema::hasColumn('lessons', 'file_url')) {
            Schema::table('lessons', function (Blueprint $table) {
                $table->text('file_url')->nullable()->after('document_url');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert type ENUM to original values
        DB::statement("ALTER TABLE lessons MODIFY COLUMN type ENUM('text', 'video', 'live', 'audio', 'document', 'interactive', 'assignment') DEFAULT 'text'");
        
        // Remove added columns
        Schema::table('lessons', function (Blueprint $table) {
            if (Schema::hasColumn('lessons', 'is_published')) {
                $table->dropColumn('is_published');
            }
            if (Schema::hasColumn('lessons', 'file_url')) {
                $table->dropColumn('file_url');
            }
        });
    }
};
