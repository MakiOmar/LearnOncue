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
        // Add missing columns to user_educational_stages table
        Schema::table('user_educational_stages', function (Blueprint $table) {
            if (!Schema::hasColumn('user_educational_stages', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_teaching');
            }
        });

        // Add missing columns to user_educational_paths table
        Schema::table('user_educational_paths', function (Blueprint $table) {
            if (!Schema::hasColumn('user_educational_paths', 'is_teaching')) {
                $table->boolean('is_teaching')->default(false)->after('is_current');
            }
            if (!Schema::hasColumn('user_educational_paths', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('is_teaching');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_educational_stages', function (Blueprint $table) {
            if (Schema::hasColumn('user_educational_stages', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
        });

        Schema::table('user_educational_paths', function (Blueprint $table) {
            if (Schema::hasColumn('user_educational_paths', 'sort_order')) {
                $table->dropColumn('sort_order');
            }
            if (Schema::hasColumn('user_educational_paths', 'is_teaching')) {
                $table->dropColumn('is_teaching');
            }
        });
    }
};