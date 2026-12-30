<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('educational_stages', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->text('description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('educational_stages', function (Blueprint $table) {
            $table->dropColumn(['description', 'description_ar']);
        });

        Schema::table('subjects', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
