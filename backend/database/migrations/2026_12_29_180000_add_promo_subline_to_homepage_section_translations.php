<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('homepage_section_translations', function (Blueprint $table) {
            $table->string('promo_subline')->nullable()->after('subtitle');
        });
    }

    public function down(): void
    {
        Schema::table('homepage_section_translations', function (Blueprint $table) {
            $table->dropColumn('promo_subline');
        });
    }
};