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
        // Fresh installs create courses later and include faqs on that table.
        if (!Schema::hasTable('courses') || Schema::hasColumn('courses', 'faqs')) {
            return;
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->json('faqs')->nullable()->after('learning_objectives');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('faqs');
        });
    }
};
