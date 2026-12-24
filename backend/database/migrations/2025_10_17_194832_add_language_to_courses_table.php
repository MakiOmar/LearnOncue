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
        // Fresh installs create courses later and include language_code on that table.
        if (!Schema::hasTable('courses') || Schema::hasColumn('courses', 'language_code')) {
            return;
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->string('language_code', 5)->default('ar')->after('subject_id');
            $table->foreign('language_code')->references('code')->on('site_languages')->onDelete('restrict');
            $table->index('language_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['language_code']);
            $table->dropIndex(['language_code']);
            $table->dropColumn('language_code');
        });
    }
};