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
        Schema::table('educational_stages', function (Blueprint $table) {
            $table->foreignId('school_type_id')->nullable()->constrained('school_types')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('educational_stages', function (Blueprint $table) {
            $table->dropForeign(['school_type_id']);
            $table->dropColumn('school_type_id');
        });
    }
};
